<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function show(Request $request, Order $order, ShippingServiceInterface $shipping)
    {
        abort_unless($request->user()->id === $order->user_id, 403);

        $shipment = $shipping->getTracking($order->id);
        abort_if($shipment === null, 404);

        return view('shipping::tracking', compact('order', 'shipment'));
    }
}
