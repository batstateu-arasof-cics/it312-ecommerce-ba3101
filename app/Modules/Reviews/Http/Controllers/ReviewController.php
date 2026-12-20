<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Contracts\ReviewServiceInterface;
use App\Modules\Catalog\Models\Product;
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
}
