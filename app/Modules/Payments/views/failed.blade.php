@extends('layouts.app')

@section('title', 'Payment Failed')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded-lg shadow p-8 text-center">
    <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-700 text-xl font-bold">
        ✕
    </div>

    <h1 class="text-2xl font-bold text-gray-900 mb-2">Payment Failed</h1>
    <p class="text-sm text-gray-600 mb-6">
        Your payment was not completed. No charges were confirmed.
    </p>

    @if ($payment && $order)
        <div class="bg-gray-50 rounded border p-4 text-left text-sm space-y-2 mb-6">
            <div class="flex justify-between">
                <span class="text-gray-500">Order Number</span>
                <span class="font-semibold">{{ $order->number() }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Payment Status</span>
                <span class="font-semibold capitalize">{{ $payment->status }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Order Status</span>
                <span class="font-semibold capitalize">{{ $order->status }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Amount</span>
                <span class="font-semibold">₱{{ number_format($payment->amount, 2) }}</span>
            </div>
        </div>
    @else
        <p class="text-sm text-gray-500 mb-6">
            Please check your order history or try placing your order again.
        </p>
    @endif

    <div class="flex justify-center gap-3">
        <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded bg-gray-900 text-white text-sm font-medium hover:bg-gray-800">
            View My Orders
        </a>
        <a href="{{ route('catalog.index') }}" class="px-4 py-2 rounded border text-sm font-medium hover:bg-gray-50">
            Back to Shop
        </a>
    </div>
</div>
@endsection
