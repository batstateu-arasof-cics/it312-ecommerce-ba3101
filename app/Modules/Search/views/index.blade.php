@extends('layouts.app')

@section('title', 'Search')

@section('content')
<form method="GET" action="{{ route('search.index') }}" class="flex flex-wrap gap-2 mb-6 items-end">
    <input name="q" value="{{ $query }}" placeholder="Search products" class="flex-1 min-w-[200px] border rounded px-3 py-2">

    <select name="category_id" class="border rounded px-3 py-2">
        <option value="">All categories</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" {{ (isset($filters['category_id']) && (int) $filters['category_id'] === (int) $category->id) ? 'selected' : '' }}>
                {{ $category->name }}
            </option>
        @endforeach
    </select>

    <input type="number" step="0.01" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min price" class="w-28 border rounded px-3 py-2">
    <input type="number" step="0.01" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max price" class="w-28 border rounded px-3 py-2">

    <select name="sort" class="border rounded px-3 py-2">
        <option value="">Newest</option>
        <option value="price_asc" {{ (isset($filters['sort']) && $filters['sort'] === 'price_asc') ? 'selected' : '' }}>Price: low to high</option>
        <option value="price_desc" {{ (isset($filters['sort']) && $filters['sort'] === 'price_desc') ? 'selected' : '' }}>Price: high to low</option>
        <option value="newest" {{ (isset($filters['sort']) && $filters['sort'] === 'newest') ? 'selected' : '' }}>Newest</option>
    </select>

    <button class="bg-gray-900 text-white rounded px-4 py-2">Search</button>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block p-3">
            <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
            <p class="font-medium">{{ $product->name }}</p>
            <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
        </a>
    @endforeach
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection