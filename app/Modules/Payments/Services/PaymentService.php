<?php

namespace App\Modules\Payments\Services;

use App\Contracts\PaymentServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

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
            } catch (Throwable $e) {
                // Gateway down: the order stays pending and the customer stays on our site.
                Log::warning('Could not create checkout', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        return $payment;
    }

    public function handleWebhook(array $payload): void
    {
        Log::info('Payment webhook received', $payload);

        $gatewayReference = data_get($payload, 'data.id');
        $eventType = $payload['type'] ?? null;

        if (! is_string($gatewayReference) || $gatewayReference === '') {
            Log::warning('Payment webhook missing gateway reference', $payload);

            return;
        }

        $confirmedPayment = DB::transaction(function () use ($gatewayReference, $eventType): ?Payment {
            $payment = Payment::where('gateway_reference', $gatewayReference)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return null;
            }

            // Gateways may resend the same webhook; ignore once finalized.
            if (in_array($payment->status, [Payment::PAID, Payment::FAILED], true)) {
                return null;
            }

            if ($eventType === 'checkout.paid') {
                $payment->update([
                    'status' => Payment::PAID,
                    'paid_at' => now(),
                ]);

                return $payment->fresh();
            }

            if ($eventType === 'checkout.failed') {
                $payment->update([
                    'status' => Payment::FAILED,
                ]);
            }

            return null;
        });

        if ($confirmedPayment) {
            PaymentConfirmed::dispatch($confirmedPayment);
        }
    }
}
