<?php

namespace App\Contracts;

use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Provided by: Reviews team
 */
interface ReviewServiceInterface
{
    /** Average of approved ratings (1-5), or null when there are none. */
    public function getAverageRating(int $productId): ?float;

    /** @return Collection<int, Review> */
    public function getApprovedForProduct(int $productId): Collection;

    public function hasReviewed(int $userId, int $productId): bool;

    public function createReview(int $userId, int $productId, int $rating, string $comment): Review;

    public function getForModeration(): LengthAwarePaginator;

    public function toggleApproval(Review $review): Review;
}
