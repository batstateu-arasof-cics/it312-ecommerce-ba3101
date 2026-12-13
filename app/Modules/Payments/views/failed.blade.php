@extends('layouts.app')

@section('title', 'Payment failed')

@section('content')
<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Payment failed</h1>

    <section class="bg-white rounded shadow p-6 space-y-4">
        <p class="rounded bg-red-100 text-red-800 px-4 py-3 text-sm">
            Your online payment was cancelled or failed. No successful payment was recorded.
        </p>

        @if ($order && $payment)
            <dl class="divide-y text-sm">
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Order number</dt>
                    <dd class="font-medium">{{ $order->number() }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Payment status</dt>
                    <dd class="capitalize font-medium text-red-600">{{ $payment->status }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Order status</dt>
                    <dd class="capitalize font-medium">{{ $order->status }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Amount</dt>
                    <dd class="font-medium">₱{{ number_format((float) $payment->amount, 2) }}</dd>
                </div>
            </dl>
        @else
            <p class="text-sm text-gray-600">
                You can review your orders or return to your cart to try again.
            </p>
        @endif

        <div class="pt-2 flex flex-wrap gap-3">
            <a href="{{ route('orders.index') }}" class="bg-gray-900 text-white rounded px-4 py-2 text-sm">View my orders</a>
            <a href="{{ route('cart.index') }}" class="border rounded px-4 py-2 text-sm">Back to cart</a>
            <a href="{{ route('catalog.index') }}" class="border rounded px-4 py-2 text-sm">Continue shopping</a>
        </div>
    </section>
</div>
@endsection
