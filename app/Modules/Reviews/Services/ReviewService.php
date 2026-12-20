<?php

namespace App\Modules\Reviews\Services;

use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ReviewService implements ReviewServiceInterface
{
    public function getAverageRating(int $productId): ?float
    {
        $average = Review::where('product_id', $productId)->where('is_approved', true)->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    /** @return Collection<int, Review> */
    public function getApprovedForProduct(int $productId): Collection
    {
        return Review::query()
            ->with('user')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->latest()
            ->get();
    }

    public function hasReviewed(int $userId, int $productId): bool
    {
        return Review::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->exists();
    }

    public function createReview(int $userId, int $productId, int $rating, string $comment): Review
    {
        return Review::query()->create([
            'user_id' => $userId,
            'product_id' => $productId,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }

    public function getForModeration(): LengthAwarePaginator
    {
        return Review::query()
            ->with(['user', 'product'])
            ->latest()
            ->paginate(15);
    }

    public function toggleApproval(Review $review): Review
    {
        $review->is_approved = ! $review->is_approved;
        $review->save();

        return $review;
    }
}
