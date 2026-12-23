@extends('layouts.app')

@section('title', 'Manage orders')

@section('content')
<h1 class="text-2xl font-bold mb-6">Manage orders</h1>

<table class="w-full bg-white rounded shadow text-sm">
    <thead class="text-left border-b">
        <tr>
            <th class="p-3">Order</th>
            <th class="p-3">Customer</th>
            <th class="p-3">Date</th>
            <th class="p-3 text-right">Total</th>
            <th class="p-3">Status</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($orders as $order)
        <tr class="border-b">
            <td class="p-3 font-medium">{{ $order->number() }}</td>
            <td class="p-3">{{ $order->user->name ?? '—' }}</td>
            <td class="p-3">{{ $order->created_at->format('M d, Y') }}</td>
            <td class="p-3 text-right">₱{{ number_format($order->total, 2) }}</td>
            <td class="p-3">
                @php($next = \App\Modules\Orders\Models\Order::TRANSITIONS[$order->status] ?? [])
                @if (empty($next))
                    <span class="capitalize">{{ $order->status }}</span>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="border rounded px-2 py-1">
                            <option value="{{ $order->status }}" selected disabled>{{ ucfirst($order->status) }}</option>
                            @foreach ($next as $status)
                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <button class="bg-gray-900 text-white rounded px-3 py-1">Update</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="mt-6">{{ $orders->links() }}</div>
@endsection
