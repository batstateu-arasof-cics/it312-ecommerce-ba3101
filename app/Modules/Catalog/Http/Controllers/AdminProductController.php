<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;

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
        $imagePath = $this->storeUploadedImage($request);

        if ($imagePath === false) {
            return back()->withInput()->withErrors([
                'image' => 'The image could not be stored. Please try again.',
            ]);
        }

        $created = false;

        try {
            $product = DB::transaction(function () use ($data, $imagePath) {
                return Product::create([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'price' => $data['price'],
                    'is_active' => $data['is_active'],
                    'image' => $imagePath,
                ]);
            });
            $created = $product->exists;
        } finally {
            if (! $created && is_string($imagePath)) {
                $this->deleteStoredImage($imagePath);
            }
        }

        if (! $created) {
            return back()->withInput()->with('error', 'The product could not be created.');
        }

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
        $newImagePath = $this->storeUploadedImage($request);

        if ($newImagePath === false) {
            return back()->withInput()->withErrors([
                'image' => 'The image could not be stored. Please try again.',
            ]);
        }

        $oldImagePath = $product->image;
        $attributes = [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_active' => $data['is_active'],
        ];

        if (is_string($newImagePath)) {
            $attributes['image'] = $newImagePath;
        }

        $updated = false;

        try {
            $updated = DB::transaction(
                fn () => $product->update($attributes),
            );
        } finally {
            if (! $updated && is_string($newImagePath)) {
                $this->deleteStoredImage($newImagePath);
            }
        }

        if (! $updated) {
            return back()->withInput()->with('error', 'The product could not be updated.');
        }

        if (is_string($newImagePath)
            && $oldImagePath !== $newImagePath
            && ! $this->deleteStoredImage($oldImagePath)) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Product updated, but the previous image could not be removed.');
        }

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

        $imagePath = $product->image;

        try {
            $deleted = DB::transaction(fn () => $product->delete());
        } catch (QueryException) {
            return redirect()->route('admin.products.index')
                ->with('error', 'This product cannot be deleted because it is referenced by other records. Deactivate it instead.');
        }

        if (! $deleted) {
            return redirect()->route('admin.products.index')
                ->with('error', 'The product could not be deleted.');
        }

        if (! $this->deleteStoredImage($imagePath)) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Product deleted, but its image could not be removed.');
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'The selected category does not exist.',
            'name.required' => 'Please enter a product name.',
            'price.required' => 'Please enter a price.',
            'price.decimal' => 'The price may have up to 2 decimal places.',
            'price.gt' => 'The price must be greater than zero.',
            'is_active.required' => 'Please select whether the product is active.',
            'image.image' => 'The uploaded file must be a valid image.',
            'image.mimes' => 'The image must be a JPG, JPEG, PNG, or WEBP file.',
            'image.max' => 'The image may not be larger than 2 MB.',
        ]);
    }

    private function storeUploadedImage(Request $request): string|false|null
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        try {
            return $request->file('image')->store('products', 'public');
        } catch (FilesystemException $exception) {
            Log::error('Unable to store uploaded product image.', ['exception' => $exception]);

            return false;
        }
    }

    private function deleteStoredImage(?string $path): bool
    {
        if (! is_string($path)
            || ! Str::startsWith($path, 'products/')
            || str_contains($path, '\\')
            || in_array('..', explode('/', $path), true)) {
            return true;
        }

        try {
            $deleted = Storage::disk('public')->delete($path);
        } catch (FilesystemException $exception) {
            Log::warning('Unable to remove product image file.', [
                'path' => $path,
                'exception' => $exception,
            ]);

            return false;
        }

        if (! $deleted) {
            Log::warning('Unable to remove product image file.', ['path' => $path]);
        }

        return $deleted;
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
