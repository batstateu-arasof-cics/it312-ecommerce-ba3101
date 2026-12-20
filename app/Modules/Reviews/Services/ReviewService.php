<?php

namespace App\Modules\Reviews\Services;

use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;

class ReviewService implements ReviewServiceInterface
{
    public function getAverageRating(int $productId): ?float
    {
        $average = Review::where('product_id', $productId)->where('is_approved', true)->avg('rating');

        return $average === null ? null : round((float) $average, 1);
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

    public function getForUserAndProduct(int $userId, int $productId): ?Review
    {
        return Review::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();
    }

    public function updateReview(Review $review, int $rating, string $comment): bool
    {
        $review->rating = $rating;
        $review->comment = $comment;

        return $review->save();
    }

    public function deleteReview(Review $review): bool
    {
        return (bool) $review->delete();
    }
}
