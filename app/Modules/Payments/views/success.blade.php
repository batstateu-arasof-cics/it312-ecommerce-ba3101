@extends('layouts.app')

@section('title', 'Payment successful')

@section('content')
<div class="max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Payment successful</h1>

    <section class="bg-white rounded shadow p-6 space-y-4">
        @if ($order && $payment)
            @if ($payment->status === \App\Modules\Payments\Models\Payment::PAID)
                <p class="rounded bg-green-100 text-green-800 px-4 py-3 text-sm">
                    Your payment has been confirmed. Thank you for your order.
                </p>
            @else
                <p class="rounded bg-yellow-100 text-yellow-800 px-4 py-3 text-sm">
                    You returned from the payment gateway. Final payment confirmation may take a moment.
                </p>
            @endif

            <dl class="divide-y text-sm">
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Order number</dt>
                    <dd class="font-medium">{{ $order->number() }}</dd>
                </div>
                <div class="py-2 flex justify-between gap-4">
                    <dt class="text-gray-600">Payment status</dt>
                    <dd class="capitalize font-medium">{{ $payment->status }}</dd>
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
                Your return from the payment gateway was received. Check your order history for the latest order and payment status.
            </p>
        @endif

        <div class="pt-2 flex flex-wrap gap-3">
            <a href="{{ route('orders.index') }}" class="bg-gray-900 text-white rounded px-4 py-2 text-sm">View my orders</a>
            <a href="{{ route('catalog.index') }}" class="border rounded px-4 py-2 text-sm">Continue shopping</a>
        </div>
    </section>
</div>
@endsection
