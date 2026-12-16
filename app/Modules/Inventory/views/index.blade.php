@extends('layouts.app')

@section('title', 'Inventory stock')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Inventory stock</h1>
    <a href="{{ route('admin.dashboard') }}" class="text-sm text-blue-700 hover:underline">Admin dashboard</a>
</div>

<div class="overflow-x-auto bg-white rounded shadow">
    <table class="w-full text-left">
        <caption class="sr-only">Product stock and restock actions</caption>
        <thead class="bg-gray-100 text-sm">
            <tr>
                <th scope="col" class="px-4 py-3">Product</th>
                <th scope="col" class="px-4 py-3">Stock</th>
                <th scope="col" class="px-4 py-3">Restock</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($products as $product)
                <tr>
                    <th scope="row" class="px-4 py-3 font-medium">{{ $product->name }}</th>
                    <td class="px-4 py-3">{{ $product->stock }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.inventory.restock', $product) }}" class="flex items-center gap-2">
                            @csrf
                            <label for="quantity-{{ $product->id }}" class="sr-only">Quantity to add for {{ $product->name }}</label>
                            <input
                                id="quantity-{{ $product->id }}"
                                type="number"
                                name="quantity"
                                min="1"
                                step="1"
                                required
                                class="w-28 border rounded px-2 py-1"
                            >
                            <button type="submit" class="rounded bg-blue-700 px-3 py-1 text-white hover:bg-blue-800">
                                Add stock
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-4 py-6 text-center text-gray-500">No products found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
