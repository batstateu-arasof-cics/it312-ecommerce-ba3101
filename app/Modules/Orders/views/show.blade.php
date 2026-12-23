@extends('layouts.app')

@section('title', $order->number())

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">{{ $order->number() }}</h1>
    @if ($order->status === \App\Modules\Orders\Models\Order::PENDING)
        <form method="POST" action="{{ route('orders.cancel', $order) }}"
              onsubmit="return confirm('Cancel this order?')">
            @csrf
            <button class="bg-red-600 text-white rounded px-4 py-2">Cancel order</button>
        </form>
    @endif
</div>

<div class="grid md:grid-cols-3 gap-8">
    <div class="md:col-span-2 space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Items</h2>
            <table class="w-full text-sm">
                <thead class="text-left border-b">
                    <tr><th class="py-2">Product</th><th>Qty</th><th class="text-right">Price</th><th class="text-right">Line total</th></tr>
                </thead>
                <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-b">
                        <td class="py-2">{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-right">₱{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-right">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Shipping address</h2>
            <p class="text-sm">{{ $order->shipping_address ?? 'No address on file.' }}</p>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Tracking</h2>
            @if ($tracking)
                <dl class="text-sm grid grid-cols-3 gap-1">
                    @foreach ($tracking->toArray() as $key => $value)
                        @continue(in_array($key, ['id', 'order_id', 'created_at', 'updated_at']) || is_null($value))
                        <dt class="text-gray-600 capitalize">{{ str_replace('_', ' ', $key) }}</dt>
                        <dd class="col-span-2">{{ is_array($value) ? json_encode($value) : $value }}</dd>
                    @endforeach
                </dl>
            @else
                <p class="text-sm text-gray-600">No tracking information yet.</p>
            @endif
        </section>
    </div>

    <aside class="bg-white rounded shadow p-4 h-fit text-sm space-y-1">
        <h2 class="font-semibold mb-3">Summary</h2>
        <p class="flex justify-between"><span>Status</span><span class="capitalize">{{ $order->status }}</span></p>
        <p class="flex justify-between"><span>Payment</span>
            <span>{{ strtoupper($order->payment_method) }} · {{ $order->status === 'pending' ? 'Unpaid' : ($order->status === 'cancelled' ? 'Cancelled' : 'Paid') }}</span></p>
        <div class="border-t my-2"></div>
        <p class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format($order->subtotal, 2) }}</span></p>
        <p class="flex justify-between"><span>Discount</span><span>-₱{{ number_format($order->discount, 2) }}</span></p>
        <p class="flex justify-between"><span>Shipping</span><span>₱{{ number_format($order->shipping_fee, 2) }}</span></p>
        <p class="flex justify-between font-bold text-base"><span>Total</span><span>₱{{ number_format($order->total, 2) }}</span></p>
    </aside>
</div>
@endsection
