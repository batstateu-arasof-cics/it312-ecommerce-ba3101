@extends('layouts.app')

@section('title', 'Admin products')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Products</h1>
    <a href="{{ route('admin.products.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">
        Add product
    </a>
</div>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="border-b text-left">
            <tr>
                <th class="p-4">Image</th>
                <th class="p-4">Name</th>
                <th class="p-4">Category</th>
                <th class="p-4">Price</th>
                <th class="p-4">Status</th>
                <th class="p-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-b last:border-b-0">
                    <td class="p-4">
                        @if ($product->hasUsableImage())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-16 h-12 object-cover rounded">
                        @else
                            <span class="text-xs text-gray-500">No image available</span>
                        @endif
                    </td>
                    <td class="p-4 font-medium">{{ $product->name }}</td>
                    <td class="p-4">{{ $product->category->name }}</td>
                    <td class="p-4">₱{{ number_format($product->price, 2) }}</td>
                    <td class="p-4">
                        <span class="{{ $product->is_active ? 'text-green-700' : 'text-gray-500' }}">
                            {{ $product->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="p-4">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.products.show', $product) }}" class="underline">View</a>
                            <a href="{{ route('admin.products.edit', $product) }}" class="underline">Edit</a>
                            <form method="POST"
                                  action="{{ route('admin.products.destroy', $product) }}"
                                  onsubmit="return confirm('Delete this product? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 underline">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-6 text-center text-gray-500">No products yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $products->links() }}</div>
@endsection
