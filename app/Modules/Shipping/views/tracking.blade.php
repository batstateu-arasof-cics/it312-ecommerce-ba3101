@extends('layouts.app')

@section('title', 'Tracking')

@section('content')
<h1 class="text-2xl font-bold mb-6">Tracking for {{ $order->number() }}</h1>

<div class="bg-white rounded shadow p-6">
    <p class="mb-2"><strong>Status:</strong> <span class="capitalize">{{ $shipment->status }}</span></p>
    <p class="mb-2"><strong>Courier:</strong> {{ $shipment->courier ?: 'Not assigned yet' }}</p>
    <p><strong>Tracking number:</strong> {{ $shipment->tracking_number ?: 'Not available yet' }}</p>
</div>
@endsection
