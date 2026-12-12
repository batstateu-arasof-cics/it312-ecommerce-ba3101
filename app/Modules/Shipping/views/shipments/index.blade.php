@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
<h1 class="text-2xl font-bold mb-6">Shipments</h1>

@if ($shipments->isEmpty())
    <p>No shipments yet.</p>
@else
    <div class="space-y-4">
        @foreach ($shipments as $shipment)
            <div class="bg-white rounded shadow p-4">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <div>
                        <p class="font-semibold">{{ $shipment->order->number() }} · {{ $shipment->order->user->name }}</p>
                        <p class="text-sm text-gray-500 capitalize">{{ $shipment->status }}</p>
                    </div>
                    @if ($shipment->shipped_at)
                        <span class="text-sm text-gray-500">Shipped {{ $shipment->shipped_at->format('M d, Y') }}</span>
                    @endif
                </div>

                @if ($shipment->status !== 'shipped')
                    <form method="POST" action="{{ route('admin.shipments.ship', $shipment) }}" class="grid md:grid-cols-3 gap-3">
                        @csrf
                        <input name="courier" value="{{ old('courier', $shipment->courier) }}" placeholder="Courier" required class="border rounded px-3 py-2">
                        <input name="tracking_number" value="{{ old('tracking_number', $shipment->tracking_number) }}" placeholder="Tracking number" required class="border rounded px-3 py-2">
                        <button class="bg-blue-600 text-white rounded px-4 py-2">Mark shipped</button>
                    </form>
                @else
                    <p class="text-sm">{{ $shipment->courier }} · {{ $shipment->tracking_number }}</p>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $shipments->links() }}</div>
@endif
@endsection
