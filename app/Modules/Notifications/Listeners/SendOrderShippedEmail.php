<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderShipped;

class SendOrderShippedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderShipped $event): void
    {
        $shipment = $event->shipment;
        $order = $shipment->order;

        $this->notifications->send($order->user, 'order_shipped', [
            'order_id' => $order->id,
            'order_number' => $order->number(),
            'courier' => $shipment->courier,
            'tracking_number' => $shipment->tracking_number,
        ]);
    }
}
