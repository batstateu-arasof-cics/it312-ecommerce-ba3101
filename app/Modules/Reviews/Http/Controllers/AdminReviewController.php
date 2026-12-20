<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminReviewController
{
    public function index(ReviewServiceInterface $reviews): View
    {
        return view('reviews::admin.index', [
            'reviews' => $reviews->getForModeration(),
        ]);
    }

    public function toggle(Review $review, ReviewServiceInterface $reviews): RedirectResponse
    {
        $reviews->toggleApproval($review);

        return back()->with('status', $review->is_approved ? 'Review is now visible.' : 'Review has been hidden.');
    }
}
