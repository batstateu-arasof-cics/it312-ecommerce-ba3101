<?php

namespace App\Contracts;

use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Provided by: Reviews team
 */
interface ReviewServiceInterface
{
    /** Average of approved ratings (1-5), or null when there are none. */
    public function getAverageRating(int $productId): ?float;

    /** @return array<int, int> Review counts keyed by rating (1-5), including zero counts. */
    public function getRatingBreakdown(int $productId): array;

    public function hasReviewed(int $userId, int $productId): bool;

    public function createReview(int $userId, int $productId, int $rating, string $comment): Review;

    public function getForModeration(): LengthAwarePaginator;

    public function toggleApproval(Review $review): Review;
}
