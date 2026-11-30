<?php

namespace App\Modules\Search\Services;

use App\Contracts\SearchServiceInterface;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchService implements SearchServiceInterface
{
    public function search(string $query, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $products = Product::active()->with('category');

        if ($query !== '') {
            $products->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });
        }

        if (! empty($filters['category_id'])) {
            $products->where('category_id', (int) $filters['category_id']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $products->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $products->where('price', '<=', $filters['max_price']);
        }

        if (isset($filters['min_rating']) && $filters['min_rating'] !== '' && $filters['min_rating'] !== null) {
            $minRating = (float) $filters['min_rating'];
            $products->whereRaw(
                '(SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = products.id AND r.is_approved = 1) >= ?',
                [$minRating]
            );
        }

        $sort = $filters['sort'] ?? null;
        if ($sort === 'price_asc') {
            $products->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $products->orderBy('price', 'desc');
        } else {
            $products->latest();
        }

        return $products->paginate($perPage)->withQueryString();
    }
}
