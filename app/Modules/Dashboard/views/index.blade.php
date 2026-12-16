@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<h1 class="text-2xl font-bold mb-6">Admin dashboard</h1>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Orders</p>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </div>
    {{-- TODO (Dashboard team): average order value --}}
</div>

<div class="grid md:grid-cols-3 gap-6">
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Orders by status</h2>
        <dl class="space-y-2">
            @foreach ($summary['orders_by_status'] as $status => $count)
                <div class="flex justify-between text-sm">
                    <dt class="text-gray-600">{{ ucfirst($status) }}</dt>
                    <dd class="font-semibold">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Low stock</h2>
        @forelse ($lowStock as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->stock }} left</p>
        @empty
            <p class="text-sm text-gray-500">No low-stock products.</p>
        @endforelse
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Top 5 products by quantity sold</h2>
        @forelse ($summary['top_products'] as $product)
            <p class="flex justify-between gap-2 text-sm">
                <span>{{ $product->name }}</span>
                <span class="shrink-0 text-gray-500">{{ $product->quantity_sold }} sold</span>
            </p>
        @empty
            <p class="text-sm text-gray-500">No sales yet.</p>
        @endforelse
    </section>
</div>

{{-- TODO (Dashboard team): links to admin pages of other teams (products, orders, inventory, vouchers, reviews) as they are merged --}}
@endsection
