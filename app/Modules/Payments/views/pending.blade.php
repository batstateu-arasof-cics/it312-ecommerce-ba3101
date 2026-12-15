@extends('layouts.app')

@section('title', 'Pending online payments')

@section('content')
<div class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Pending online payments</h1>

    @if ($orders->isEmpty())
        <section class="bg-white rounded shadow p-6 space-y-4">
            <p class="text-sm text-gray-600">You have no pending online orders right now.</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('orders.index') }}" class="bg-gray-900 text-white rounded px-4 py-2 text-sm">View my orders</a>
                <a href="{{ route('catalog.index') }}" class="border rounded px-4 py-2 text-sm">Continue shopping</a>
            </div>
        </section>
    @else
        <div class="space-y-4">
            @foreach ($orders as $order)
                <section class="bg-white rounded shadow p-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="text-sm space-y-1">
                        <p class="font-medium">{{ $order->number() }}</p>
                        <p class="text-gray-600">
                            {{ $order->created_at->format('M d, Y') }} ·
                            <span class="capitalize">{{ $order->status }}</span> ·
                            ₱{{ number_format((float) $order->total, 2) }}
                        </p>
                    </div>

                    @include('payments::partials.pay-again', ['order' => $order])
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection
