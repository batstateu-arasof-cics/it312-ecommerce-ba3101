<?php

namespace App\Modules\Shipping\Http\Controllers;

use App\Events\OrderShipped;
use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\Request;

class AdminShipmentController extends Controller
{
    public function index()
    {
        $shipments = Shipment::with('order.user')->latest()->paginate(10);

        return view('shipping::shipments.index', compact('shipments'));
    }

    public function ship(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:255'],
            'tracking_number' => ['required', 'string', 'max:255'],
        ]);

        $shipment->update([
            'courier' => $data['courier'],
            'tracking_number' => $data['tracking_number'],
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        OrderShipped::dispatch($shipment);

        return back()->with('success', 'Shipment marked as shipped.');
    }
}
