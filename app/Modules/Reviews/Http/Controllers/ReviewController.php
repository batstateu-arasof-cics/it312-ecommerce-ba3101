<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Contracts\ReviewServiceInterface;
use App\Modules\Catalog\Models\Product;
use App\Modules\Reviews\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController
{
    public function store(
        Request $request,
        Product $product,
        OrderServiceInterface $orders,
        ReviewServiceInterface $reviews,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($orders->hasPurchased($user->id, $product->id), 403, 'Only customers who purchased this product can review it.');

        if ($reviews->hasReviewed($user->id, $product->id)) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this product.',
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $reviews->createReview($user->id, $product->id, (int) $validated['rating'], $validated['comment']);

        return back()->with('status', 'Your review has been submitted.');
    }

    public function update(
        Request $request,
        Product $product,
        Review $review,
        ReviewServiceInterface $reviews,
    ): RedirectResponse {
        $this->ensureOwner($request, $product, $review);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        abort_unless(
            $reviews->updateReview($review, (int) $validated['rating'], $validated['comment']),
            500,
            'Unable to update your review.',
        );

        return back()->with('status', 'Your review has been updated.');
    }

    public function destroy(
        Request $request,
        Product $product,
        Review $review,
        ReviewServiceInterface $reviews,
    ): RedirectResponse {
        $this->ensureOwner($request, $product, $review);

        abort_unless($reviews->deleteReview($review), 500, 'Unable to delete your review.');

        return back()->with('status', 'Your review has been deleted.');
    }

    private function ensureOwner(Request $request, Product $product, Review $review): void
    {
        $user = $request->user();

        abort_unless(
            $user
                && (int) $review->user_id === (int) $user->getAuthIdentifier()
                && (int) $review->product_id === (int) $product->getKey(),
            403,
        );
    }
}
