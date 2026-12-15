@extends('layouts.app')

@section('title', 'Payment confirmation')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded shadow p-6 space-y-4">
    <h1 class="text-2xl font-bold">Thanks for checking out</h1>
    <p class="text-gray-700">
        Order {{ $order->number() }} · Status:
        <span class="capitalize">{{ $order->status }}</span>
    </p>
    <p class="text-sm text-gray-600">We update payment status only after verifying the gateway webhook.</p>
    <a href="{{ route('orders.index') }}" class="inline-block bg-gray-900 text-white rounded px-4 py-2 text-sm">View my orders</a>
</div>
@endsection
