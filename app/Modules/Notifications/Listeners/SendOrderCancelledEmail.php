<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;

class SendOrderCancelledEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderCancelled $event): void
    {
        $order = $event->order;

        $this->notifications->send($order->user, 'order_cancelled', [
            'order_id' => $order->id,
            'order_number' => $order->number(),
            'total' => number_format((float) $order->total, 2),
        ]);
    }
}
