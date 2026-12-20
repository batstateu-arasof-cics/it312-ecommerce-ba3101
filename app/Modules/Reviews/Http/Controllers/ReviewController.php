<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Contracts\ReviewServiceInterface;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController
{
    public function store(
        Request $request,
        Product $product,
        ReviewServiceInterface $reviews,
    ): RedirectResponse {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $reviews->createReview(
            $request->user()->id,
            $product->id,
            (int) $validated['rating'],
            $validated['comment'],
        );

        return back()->with('status', 'Your review has been submitted.');
    }
}
