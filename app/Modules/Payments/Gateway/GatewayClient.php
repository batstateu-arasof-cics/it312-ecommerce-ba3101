<?php

namespace App\Modules\Payments\Gateway;

use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

/**
 * Talks to the payment gateway's API (the mock gateway by default; see /mock-gateway/index.php).
 * Settings: config('services.payment_gateway').
 */
class GatewayClient
{
    /**
     * @return array{id: string, checkout_url: string, status: string}
     *
     * @throws \Illuminate\Http\Client\RequestException|\Illuminate\Http\Client\ConnectionException
     */
    public function createCheckout(Payment $payment): array
    {
        $config = config('services.payment_gateway');

        if ($config['driver'] === 'paymongo') {
            return $this->createPayMongoCheckout($payment, $config);
        }

        if ($config['driver'] !== 'mock') {
            throw new UnexpectedValueException('Unsupported payment gateway driver.');
        }

        $response = Http::withToken($config['secret'])
            ->acceptJson()
            ->timeout(10)
            ->post(rtrim($config['url'], '/').'/v1/checkouts', [
                'amount' => (float) $payment->amount,
                'reference' => 'PAY-'.$payment->id,
                'success_url' => route('payments.success', ['order' => $payment->order_id]),
                'cancel_url' => route('payments.failed', ['order' => $payment->order_id]),
                'webhook_url' => url('/payments/webhook'),
            ])
            ->throw()
            ->json();

        $id = data_get($response, 'id');
        $checkoutUrl = data_get($response, 'checkout_url');

        if (! is_string($id) || ! is_string($checkoutUrl) || $id === '' || $checkoutUrl === '') {
            throw new UnexpectedValueException('Mock gateway returned an invalid checkout.');
        }

        $status = data_get($response, 'status');

        return [
            'id' => $id,
            'checkout_url' => $checkoutUrl,
            'status' => is_string($status) ? $status : 'open',
        ];
    }

    private function createPayMongoCheckout(Payment $payment, array $config): array
    {
        if (blank($config['secret'])) {
            throw new UnexpectedValueException('PayMongo secret key is not configured.');
        }

        if (blank($config['paymongo_url'])) {
            throw new UnexpectedValueException('PayMongo API URL is not configured.');
        }

        $response = Http::withBasicAuth($config['secret'], '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(rtrim($config['paymongo_url'], '/').'/v2/checkout_sessions', [
                'data' => [
                    'attributes' => [
                        'line_items' => [[
                            'name' => 'Order '.$payment->order_id,
                            'amount' => (int) round((float) $payment->amount * 100),
                            'currency' => 'PHP',
                            'quantity' => 1,
                        ]],
                        'payment_method_types' => ['card', 'gcash', 'qrph'],
                        'success_url' => route('payments.success', ['order' => $payment->order_id]),
                        'cancel_url' => route('payments.failed', ['order' => $payment->order_id]),
                        'reference_number' => 'PAY-'.$payment->id,
                        'metadata' => [
                            'payment_id' => (string) $payment->id,
                            'order_id' => (string) $payment->order_id,
                        ],
                    ],
                ],
            ])
            ->throw()
            ->json();

        $id = data_get($response, 'data.id');
        $checkoutUrl = data_get($response, 'data.attributes.checkout_url');

        if (! is_string($id) || ! is_string($checkoutUrl) || $id === '' || $checkoutUrl === '') {
            throw new UnexpectedValueException('PayMongo returned an invalid checkout session.');
        }

        return [
            'id' => $id,
            'checkout_url' => $checkoutUrl,
            'status' => 'active',
        ];
    }

    /** The signature the gateway puts in the X-Mock-Signature header for this raw body. */
    public function expectedSignature(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, config('services.payment_gateway.webhook_secret'));
    }

    public function hasValidWebhookSignature(
        string $rawBody,
        ?string $mockSignature,
        ?string $paymongoSignature,
    ): bool {
        $config = config('services.payment_gateway');

        if ($config['driver'] === 'mock') {
            return is_string($mockSignature)
                && $mockSignature !== ''
                && hash_equals($this->expectedSignature($rawBody), $mockSignature);
        }

        if ($config['driver'] !== 'paymongo' || blank($config['webhook_secret']) || ! is_string($paymongoSignature)) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $paymongoSignature) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key] = $value;
            }
        }

        if (! isset($parts['t'], $parts['te']) || ! ctype_digit($parts['t']) || $parts['te'] === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $parts['t'].'.'.$rawBody, $config['webhook_secret']);

        return hash_equals($expected, $parts['te']);
    }
}
