<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\PaymentConfirmed;

class SendPaymentConfirmedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(PaymentConfirmed $event): void
    {
        $payment = $event->payment;
        $order = $payment->order;

        $this->notifications->send($order->user, 'payment_confirmed', [
            'order_id' => $order->id,
            'order_number' => $order->number(),
            'amount' => number_format((float) $payment->amount, 2),
            'payment_method' => $payment->method,
        ]);
    }
}
