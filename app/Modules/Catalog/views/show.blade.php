@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="grid md:grid-cols-2 gap-8 bg-white rounded shadow p-6">
    @php($imageUrls = $product->imageUrls())
    <div>
        <img id="product-gallery-main" src="{{ $imageUrls[0] ?? $product->imageUrl() }}"
             alt="{{ $product->name }}" class="w-full rounded">
        @if (count($imageUrls) > 1)
            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3 mt-4">
                @foreach ($imageUrls as $index => $imageUrl)
                    <button type="button" class="rounded focus:outline-none focus:ring-2 focus:ring-gray-900"
                            data-product-image="{{ $imageUrl }}"
                            aria-label="Show product image {{ $index + 1 }}"
                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                        <img src="{{ $imageUrl }}" alt="" class="w-full h-20 object-cover rounded">
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div>
        <p class="text-sm text-gray-500">{{ $product->category->name }}</p>
        <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
        <p class="text-2xl font-bold my-3">₱{{ number_format($product->price, 2) }}</p>
        <p class="text-sm mb-4">{{ $product->stock > 0 ? $product->stock.' in stock' : 'Out of stock' }}</p>
        <p class="mb-6 whitespace-pre-line">{{ $product->description }}</p>

        {{-- Integration point: Cart team owns the cart.add route --}}
        @auth
            <form method="POST" action="{{ route('cart.add', $product) }}" class="flex gap-2">
                @csrf
                <input type="number" name="quantity" value="1" min="1" class="w-20 border rounded px-2 py-2">
                <button class="bg-gray-900 text-white rounded px-4 py-2" @disabled($product->stock < 1)>Add to cart</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="underline">Log in to buy</a>
        @endauth
    </div>
</div>

@if (count($imageUrls) > 1)
    <script>
        document.querySelectorAll('[data-product-image]').forEach((thumbnail) => {
            thumbnail.addEventListener('click', () => {
                document.getElementById('product-gallery-main').src = thumbnail.dataset.productImage;
                document.querySelectorAll('[data-product-image]').forEach((item) => {
                    item.setAttribute('aria-pressed', item === thumbnail ? 'true' : 'false');
                });
            });
        });
    </script>
@endif

{{-- Integration point: Reviews team provides this partial. It shows nothing until they create it. --}}
@includeIf('reviews::partials.product-reviews', ['product' => $product])
@endsection
