@extends('layouts.app')

@section('title', 'Sales report')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <h1 class="text-2xl font-bold">Sales report</h1>
    @include('dashboard::partials.admin-menu')
</div>

<form method="GET" action="{{ route('admin.reports.sales') }}" class="flex flex-wrap items-end gap-4 bg-white rounded shadow p-4 mb-6">
    <div>
        <label for="from" class="block text-sm font-medium mb-1">From</label>
        <input id="from" name="from" type="date" value="{{ old('from', $filters['from'] ?? '') }}" class="border rounded px-3 py-2">
    </div>
    <div>
        <label for="to" class="block text-sm font-medium mb-1">To</label>
        <input id="to" name="to" type="date" value="{{ old('to', $filters['to'] ?? '') }}" class="border rounded px-3 py-2">
    </div>
    <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">Apply dates</button>
    <a href="{{ route('admin.reports.sales') }}" class="text-sm text-gray-600 hover:underline">Clear</a>
</form>

<div class="flex justify-end mb-4">
    <a href="{{ $exportUrl }}" class="rounded border border-blue-700 px-4 py-2 text-sm text-blue-700 hover:bg-blue-50">
        Export CSV
    </a>
</div>

<div class="grid sm:grid-cols-2 gap-4">
    <section class="bg-white rounded shadow p-4">
        <h2 class="text-sm text-gray-500">Total sales</h2>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="text-sm text-gray-500">Orders</h2>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </section>
</div>
@endsection
