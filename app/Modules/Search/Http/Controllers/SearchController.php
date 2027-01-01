<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchServiceInterface $search)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,newest'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        $filters = [];
        foreach (['category_id', 'min_price', 'max_price', 'min_rating', 'sort'] as $key) {
            if (isset($validated[$key]) && $validated[$key] !== '' && $validated[$key] !== null) {
                $filters[$key] = $validated[$key];
            }
        }

        $products = $search->search($query, $filters);

        $categories = Category::orderBy('name')->get();

        return view('search::index', compact('products', 'query', 'categories', 'filters'));
    }
}
