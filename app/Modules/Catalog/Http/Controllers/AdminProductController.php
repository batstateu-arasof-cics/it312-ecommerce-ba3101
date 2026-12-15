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
use Illuminate\Validation\ValidationException;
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
        $this->rejectMixedImageInputs($request);
        $uploadedImages = $this->uploadedImages($request);
        $newImagePaths = $this->storeUploadedImages($uploadedImages);

        if ($newImagePaths === false) {
            return back()->withInput()->withErrors(['images' => 'One or more images could not be stored. Please try again.']);
        }

        $imageValue = $this->serializeImagePaths($newImagePaths);
        if ($imageValue === false) {
            $this->deleteStoredImages($newImagePaths);

            return back()->withInput()->withErrors([
                'images' => 'These image paths exceed the product image storage limit. Choose fewer images.',
            ]);
        }

        $created = false;

        try {
            $product = DB::transaction(function () use ($data, $imageValue) {
                return Product::create([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'price' => $data['price'],
                    'is_active' => $data['is_active'],
                    'image' => $imageValue,
                ]);
            });
            $created = $product->exists;
        } finally {
            if (! $created) {
                $this->deleteStoredImages($newImagePaths);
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
        $this->rejectMixedImageInputs($request);

        $oldImagePaths = $product->imagePaths();
        $legacyUpload = $request->hasFile('image');
        $uploadedImages = $this->uploadedImages($request);
        $removalPaths = $this->validatedRemovalPaths($request, $oldImagePaths);
        $retainedPaths = $legacyUpload
            ? []
            : array_values(array_diff($oldImagePaths, $removalPaths));
        $resultingCount = count($retainedPaths) + count($uploadedImages);

        if ($resultingCount > 3) {
            throw ValidationException::withMessages([
                'images' => 'A product may have no more than 3 images. Remove an existing image or select fewer uploads.',
            ]);
        }

        $newImagePaths = $this->storeUploadedImages($uploadedImages);

        if ($newImagePaths === false) {
            return back()->withInput()->withErrors(['images' => 'One or more images could not be stored. Please try again.']);
        }

        $resultingPaths = array_values(array_unique(array_merge($retainedPaths, $newImagePaths)));
        $imageChanged = $legacyUpload || $removalPaths !== [] || $newImagePaths !== [];
        $imageValue = $imageChanged ? $this->serializeImagePaths($resultingPaths) : null;

        if ($imageValue === false) {
            $this->deleteStoredImages($newImagePaths);

            return back()->withInput()->withErrors([
                'images' => 'These image paths exceed the product image storage limit. Choose fewer images.',
            ]);
        }

        $attributes = [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'is_active' => $data['is_active'],
        ];

        if ($imageChanged) {
            $attributes['image'] = $imageValue;
        }

        $updated = false;

        try {
            $updated = DB::transaction(
                fn () => $product->update($attributes),
            );
        } finally {
            if (! $updated) {
                $this->deleteStoredImages($newImagePaths);
            }
        }

        if (! $updated) {
            return back()->withInput()->with('error', 'The product could not be updated.');
        }

        $removedImagePaths = array_values(array_diff($oldImagePaths, $resultingPaths));
        if ($imageChanged && ! $this->deleteStoredImages($removedImagePaths)) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Product updated, but one or more removed images could not be deleted.');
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

        $imagePaths = $product->imagePaths();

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

        if (! $this->deleteStoredImages($imagePaths)) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Product deleted, but one or more images could not be removed.');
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
            'images' => ['sometimes', 'array', 'max:3'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_images' => ['sometimes', 'array', 'max:3'],
            'remove_images.*' => ['required', 'string'],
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
            'images.max' => 'Select no more than 3 images.',
            'images.*.image' => 'Every uploaded file must be a valid image.',
            'images.*.mimes' => 'Images must be JPG, JPEG, PNG, or WEBP files.',
            'images.*.max' => 'Each image may not be larger than 2 MB.',
        ]);
    }

    private function rejectMixedImageInputs(Request $request): void
    {
        if ($request->hasFile('image') && $this->multipleUploadedImages($request) !== []) {
            throw ValidationException::withMessages([
                'image' => 'Use either the legacy image upload or the multiple image upload, not both.',
            ]);
        }
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function uploadedImages(Request $request): array
    {
        if ($request->hasFile('image')) {
            return [$request->file('image')];
        }

        return $this->multipleUploadedImages($request);
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function multipleUploadedImages(Request $request): array
    {
        $images = $request->file('images', []);

        return is_array($images) ? $this->flattenUploadedImages($images) : [];
    }

    /**
     * @param  array<mixed>  $files
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function flattenUploadedImages(array $files): array
    {
        $uploads = [];

        foreach ($files as $file) {
            if (is_array($file)) {
                array_push($uploads, ...$this->flattenUploadedImages($file));
            } elseif ($file instanceof \Illuminate\Http\UploadedFile) {
                $uploads[] = $file;
            }
        }

        return $uploads;
    }

    /**
     * @param  list<string>  $existingPaths
     * @return list<string>
     */
    private function validatedRemovalPaths(Request $request, array $existingPaths): array
    {
        $removals = $request->input('remove_images', []);

        if (! is_array($removals)) {
            throw ValidationException::withMessages([
                'remove_images' => 'The selected image removals are invalid.',
            ]);
        }

        foreach ($removals as $path) {
            if (! is_string($path) || ! in_array($path, $existingPaths, true)) {
                throw ValidationException::withMessages([
                    'remove_images' => 'You may only remove images currently associated with this product.',
                ]);
            }
        }

        return array_values(array_unique($removals));
    }

    /**
     * @param  list<\Illuminate\Http\UploadedFile>  $uploads
     * @return list<string>|false
     */
    private function storeUploadedImages(array $uploads): array|false
    {
        $storedPaths = [];

        foreach ($uploads as $upload) {
            try {
                $extension = strtolower((string) $upload->guessExtension());
                if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $this->deleteStoredImages($storedPaths);

                    return false;
                }

                do {
                    $filename = bin2hex(random_bytes(12)).'.'.$extension;
                    $path = 'products/'.$filename;
                    $exists = Storage::disk('public')->exists($path);
                } while ($exists);

                $storedPath = $upload->storeAs('products', $filename, 'public');
                if (! is_string($storedPath)) {
                    $this->deleteStoredImages($storedPaths);

                    return false;
                }

                $storedPaths[] = $storedPath;
            } catch (FilesystemException $exception) {
                $this->deleteStoredImages($storedPaths);
                Log::error('Unable to store uploaded product image.', ['exception' => $exception]);

                return false;
            } catch (\Exception $exception) {
                $this->deleteStoredImages($storedPaths);
                Log::error('Unable to store uploaded product image.', ['exception' => $exception]);

                return false;
            }
        }

        return $storedPaths;
    }

    /**
     * Keep the legacy scalar representation for one image and compact JSON for galleries.
     *
     * @param  list<string>  $paths
     */
    private function serializeImagePaths(array $paths): string|null|false
    {
        if ($paths === []) {
            return null;
        }

        if (count($paths) === 1) {
            return strlen($paths[0]) <= 255 ? $paths[0] : false;
        }

        $json = json_encode($paths, JSON_UNESCAPED_SLASHES);

        return is_string($json) && strlen($json) <= 255 ? $json : false;
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteStoredImages(array $paths): bool
    {
        $success = true;

        foreach (array_unique($paths) as $path) {
            if (! is_string($path)
                || ! Str::startsWith($path, 'products/')
                || str_contains($path, '\\')
                || in_array('..', explode('/', $path), true)) {
                continue;
            }

            try {
                if (! Storage::disk('public')->delete($path)) {
                    $success = false;
                    Log::warning('Unable to remove product image file.', ['path' => $path]);
                }
            } catch (FilesystemException $exception) {
                $success = false;
                Log::warning('Unable to remove product image file.', [
                    'path' => $path,
                    'exception' => $exception,
                ]);
            }
        }

        return $success;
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
