@extends('layouts.app')

@section('title', 'Payment not completed')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded shadow p-6 space-y-4">
    <h1 class="text-2xl font-bold">Payment was not completed</h1>
    <p class="text-gray-700">
        Order {{ $order->number() }} · Status:
        <span class="capitalize">{{ $order->status }}</span>
    </p>
    <p class="text-sm text-gray-600">You can try payment again while the order is pending.</p>
    <a href="{{ route('payments.pending') }}" class="inline-block bg-gray-900 text-white rounded px-4 py-2 text-sm">Try payment again</a>
</div>
@endsection
