<?php

namespace App\Modules\Payments\Services;

use App\Contracts\PaymentServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Exceptions\CheckoutCreationFailed;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(private GatewayClient $gateway) {}

    public function createPayment(Order $order, string $method): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $method,
            'status' => Payment::PENDING,
            'amount' => $order->total,
        ]);

        if ($method === 'online') {
            try {
                $checkout = $this->gateway->createCheckout($payment);

                $payment->update([
                    'gateway_reference' => $checkout['id'],
                    'checkout_url' => $checkout['checkout_url'],
                ]);
            } catch (ConnectionException|RequestException|UnexpectedValueException $e) {
                $payment->update(['status' => Payment::FAILED]);
                Log::warning('Could not create checkout', ['payment' => $payment->id, 'error' => $e->getMessage()]);
                throw new CheckoutCreationFailed($e);
            }
        }

        return $payment;
    }

    public function handleWebhook(array $payload): void
    {
        $eventType = null;
        foreach ([
            $payload['type'] ?? null,
            data_get($payload, 'data.attributes.type'),
            data_get($payload, 'data.type'),
        ] as $candidate) {
            if (is_string($candidate) && in_array($candidate, [
                'checkout.paid',
                'checkout.failed',
                'checkout_session.payment.paid',
                'checkout_session.payment.failed',
            ], true)) {
                $eventType = $candidate;
                break;
            }
        }

        $checkout = data_get($payload, 'data.data')
            ?? data_get($payload, 'data.attributes.data')
            ?? (($payload['type'] ?? null) === 'checkout_session' ? $payload : null)
            ?? ($payload['data'] ?? []);
        $reference = is_array($checkout) ? ($checkout['id'] ?? null) : null;
        $checkoutPayments = data_get($payload, 'attributes.payments', []);
        $hasPaidCheckoutPayment = is_array($checkoutPayments)
            && in_array('paid', array_map(
                fn ($payment): mixed => data_get($payment, 'attributes.status'),
                $checkoutPayments,
            ), true);
        $isPaidCheckoutResource = ($payload['type'] ?? null) === 'checkout_session'
            && (
                data_get($payload, 'attributes.payment_intent.attributes.status') === 'succeeded'
                || $hasPaidCheckoutPayment
            );

        $status = match ($eventType) {
            'checkout.paid', 'checkout_session.payment.paid' => Payment::PAID,
            'checkout.failed', 'checkout_session.payment.failed' => Payment::FAILED,
            default => $isPaidCheckoutResource ? Payment::PAID : null,
        };

        if ($status === null || ! is_string($reference) || $reference === '') {
            return;
        }

        $confirmedPayment = DB::transaction(function () use ($reference, $status): ?Payment {
            $payment = Payment::where('gateway_reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $payment || $payment->status !== Payment::PENDING) {
                return null;
            }

            $payment->update([
                'status' => $status,
                'paid_at' => $status === Payment::PAID ? now() : null,
            ]);

            return $status === Payment::PAID ? $payment->fresh() : null;
        });

        if ($confirmedPayment) {
            PaymentConfirmed::dispatch($confirmedPayment);
        }
    }
}
