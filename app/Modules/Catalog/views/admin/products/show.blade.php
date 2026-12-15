@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
    <div class="flex gap-3">
        <a href="{{ route('admin.products.edit', $product) }}" class="border rounded px-4 py-2">Edit</a>
        <a href="{{ route('admin.products.index') }}" class="border rounded px-4 py-2">Back</a>
    </div>
</div>

<div class="bg-white rounded shadow p-6 space-y-3">
    <div class="mb-4">
        @if ($product->hasUsableImage())
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="max-w-md w-full rounded">
        @else
            <p class="text-sm text-gray-500">No image available.</p>
        @endif
    </div>
    <p><span class="font-medium">Category:</span> {{ $product->category->name }}</p>
    <p><span class="font-medium">Price:</span> ₱{{ number_format($product->price, 2) }}</p>
    <p>
        <span class="font-medium">Status:</span>
        {{ $product->is_active ? 'Active' : 'Inactive' }}
    </p>
    <div>
        <p class="font-medium mb-1">Description</p>
        <p class="whitespace-pre-line">{{ $product->description ?: 'No description.' }}</p>
    </div>
</div>
@endsection
