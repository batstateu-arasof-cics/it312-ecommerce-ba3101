<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->latest()->paginate(15);

        return view('catalog::admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateProduct($request);
        $data['slug'] = $this->uniqueSlug(Str::slug($request->string('name')->toString()));

        Product::create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_active' => $data['is_active'],
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $product->load('category');

        return view('catalog::admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('catalog::admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validateProduct($request);
        $data['slug'] = $this->uniqueSlug(
            Str::slug($request->string('name')->toString()),
            $product->id,
        );

        $product->update([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_active' => $data['is_active'],
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        if (Schema::hasTable('order_items')
            && DB::table('order_items')->where('product_id', $product->id)->exists()) {
            return redirect()->route('admin.products.index')
                ->with('error', 'This product cannot be deleted because it has order history. Deactivate it instead.');
        }

        try {
            $product->delete();
        } catch (QueryException) {
            return redirect()->route('admin.products.index')
                ->with('error', 'This product cannot be deleted because it is referenced by other records. Deactivate it instead.');
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'is_active' => ['required', 'boolean'],
        ], [
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'The selected category does not exist.',
            'name.required' => 'Please enter a product name.',
            'price.required' => 'Please enter a price.',
            'price.decimal' => 'The price may have up to 2 decimal places.',
            'price.gt' => 'The price must be greater than zero.',
            'is_active.required' => 'Please select whether the product is active.',
        ]);
    }

    private function uniqueSlug(string $baseSlug, ?int $ignoreProductId = null): string
    {
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'product';
        $slug = $baseSlug;
        $number = 2;

        while ($this->slugExists($slug, $ignoreProductId)) {
            $slug = $baseSlug.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreProductId = null): bool
    {
        $query = Product::where('slug', $slug);

        if ($ignoreProductId !== null) {
            $query->where('id', '!=', $ignoreProductId);
        }

        return $query->exists();
    }
}
