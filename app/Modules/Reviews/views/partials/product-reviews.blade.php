{{-- Included by Catalog team's product page: @includeIf('reviews::partials.product-reviews', ['product' => $product]) --}}
@php
    $reviews = \App\Modules\Reviews\Models\Review::with('user')
        ->where('product_id', $product->id)
        ->where('is_approved', true)
        ->latest()
        ->get();
    $reviewService = app(\App\Contracts\ReviewServiceInterface::class);
    $average = $reviewService->getAverageRating($product->id);
    $viewer = auth()->user();
    $ownReview = $viewer ? $reviewService->getForUserAndProduct($viewer->id, $product->id) : null;
    $hasReviewed = $ownReview !== null;
    $publicReviews = $ownReview
        ? $reviews->reject(fn ($review) => $review->is($ownReview))
        : $reviews;
    $canReview = $viewer
        && ! $hasReviewed
        && app(\App\Contracts\OrderServiceInterface::class)->hasPurchased($viewer->id, $product->id);
@endphp

<section class="bg-white rounded shadow p-6 mt-8">
    <h2 class="text-lg font-semibold mb-1">Reviews</h2>
    <p class="text-sm text-gray-600 mb-4">
        {{ $average !== null ? number_format($average, 1).' / 5 from '.$reviews->count().' review(s)' : 'No reviews yet.' }}
    </p>

    @if (session('status'))
        <p role="status" class="text-sm text-green-700 mb-4">{{ session('status') }}</p>
    @endif

    @if ($canReview)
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
            @error('review')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror

            <button type="submit" class="mt-3 bg-gray-900 text-white rounded px-4 py-2">Submit review</button>
        </form>
    @elseif ($viewer && $hasReviewed)
        <p class="border-t py-4 text-sm text-gray-600">You have already reviewed this product.</p>
    @elseif ($viewer)
        <p class="border-t py-4 text-sm text-gray-600">Purchase this product to leave a review.</p>
    @else
        <p class="border-t py-4 text-sm text-gray-600">
            <a href="{{ route('login') }}" class="underline">Log in</a> and purchase this product to leave a review.
        </p>
    @endif

    @if ($ownReview)
        <div class="border-t py-4">
            <h3 class="font-semibold">Your review</h3>
            @unless ($ownReview->is_approved)
                <p class="text-sm text-gray-600">Your review is hidden from other customers.</p>
            @endunless

            <form method="POST" action="{{ route('reviews.update', ['product' => $product->slug, 'review' => $ownReview]) }}" class="mt-3">
                @csrf
                @method('PATCH')
                <label for="edit-review-rating" class="block text-sm font-medium mb-1">Your rating</label>
                <select id="edit-review-rating" name="rating" required class="border rounded px-3 py-2">
                    @foreach (range(5, 1) as $rating)
                        <option value="{{ $rating }}" @selected(old('rating', $ownReview->rating) == $rating)>
                            {{ $rating }} {{ $rating === 1 ? 'star' : 'stars' }}
                        </option>
                    @endforeach
                </select>
                @error('rating')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror

                <label for="edit-review-comment" class="block text-sm font-medium mt-3 mb-1">Your review</label>
                <textarea id="edit-review-comment" name="comment" rows="4" maxlength="2000" required
                    class="w-full border rounded px-3 py-2">{{ old('comment', $ownReview->comment) }}</textarea>
                @error('comment')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
                <button type="submit" class="mt-3 rounded border px-4 py-2">Save changes</button>
            </form>

            <form method="POST" action="{{ route('reviews.destroy', ['product' => $product->slug, 'review' => $ownReview]) }}" class="mt-2">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border px-4 py-2 text-red-700">Delete your review</button>
            </form>
        </div>
    @endif

    @foreach ($publicReviews as $review)
        <div class="border-t py-3">
            <p class="text-sm"><strong>{{ $review->user->name }}</strong> · {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
            <p class="text-sm text-gray-700">{{ $review->comment }}</p>
        </div>
    @endforeach
</section>
