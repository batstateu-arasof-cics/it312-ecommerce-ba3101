<?php

namespace App\Contracts;

use App\Modules\Reviews\Models\Review;

/**
 * Provided by: Reviews team
 */
interface ReviewServiceInterface
{
    /** Average of approved ratings (1-5), or null when there are none. */
    public function getAverageRating(int $productId): ?float;

    public function hasReviewed(int $userId, int $productId): bool;

    public function createReview(int $userId, int $productId, int $rating, string $comment): Review;
}
