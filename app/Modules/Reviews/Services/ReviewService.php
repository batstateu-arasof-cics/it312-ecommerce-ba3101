<?php

namespace App\Modules\Reviews\Services;

use App\Contracts\ReviewServiceInterface;
use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReviewService implements ReviewServiceInterface
{
    public function getAverageRating(int $productId): ?float
    {
        $average = Review::where('product_id', $productId)->where('is_approved', true)->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function getRatingBreakdown(int $productId): array
    {
        $counts = Review::query()
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');
        $breakdown = array_fill(1, 5, 0);

        foreach ($counts as $rating => $total) {
            $breakdown[(int) $rating] = (int) $total;
        }

        return $breakdown;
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
