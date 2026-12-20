{{-- Included by Catalog team's product page: @includeIf('reviews::partials.product-reviews', ['product' => $product]) --}}
@php
    $reviews = \App\Modules\Reviews\Models\Review::with('user')
        ->where('product_id', $product->id)
        ->where('is_approved', true)
        ->latest()
        ->get();
    $average = app(\App\Contracts\ReviewServiceInterface::class)->getAverageRating($product->id);
@endphp

<section class="bg-white rounded shadow p-6 mt-8">
    <h2 class="text-lg font-semibold mb-1">Reviews</h2>
    <p class="text-sm text-gray-600 mb-4">
        {{ $average !== null ? $average.' / 5 from '.$reviews->count().' review(s)' : 'No reviews yet.' }}
    </p>

    @if (session('status'))
        <p role="status" class="text-sm text-green-700 mb-4">{{ session('status') }}</p>
    @endif

    @auth
        <form method="POST" action="{{ route('reviews.store', ['product' => $product->slug]) }}" class="border-t py-4">
            @csrf
            <label for="review-rating" class="block text-sm font-medium mb-1">Your rating</label>
            <select id="review-rating" name="rating" required class="border rounded px-3 py-2">
                @foreach (range(5, 1) as $rating)
                    <option value="{{ $rating }}" @selected(old('rating', 5) == $rating)>
                        {{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}
                    </option>
                @endforeach
            </select>
            @error('rating')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror

            <label for="review-comment" class="block text-sm font-medium mt-3 mb-1">Your review</label>
            <textarea id="review-comment" name="comment" rows="4" maxlength="2000" required
                class="w-full border rounded px-3 py-2">{{ old('comment') }}</textarea>
            @error('comment')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
            <button type="submit" class="mt-3 bg-gray-900 text-white rounded px-4 py-2">Submit review</button>
        </form>
    @else
        <p class="border-t py-4 text-sm text-gray-600">
            <a href="{{ route('login') }}" class="underline">Log in</a> to leave a review.
        </p>
    @endif

    @foreach ($reviews as $review)
        <div class="border-t py-3">
            <p class="text-sm"><strong>{{ $review->user->name }}</strong> · {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
            <p class="text-sm text-gray-700">{{ $review->comment }}</p>
        </div>
    @endforeach
</section>
