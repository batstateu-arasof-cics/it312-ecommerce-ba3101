<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;

/**
 * Core model. Owner: Catalog team.
 * Only Inventory team changes `stock`, through InventoryServiceInterface.
 */
class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'stock', 'image', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function imageUrl(): string
    {
        return $this->imageUrls()[0]
            ?? 'https://placehold.co/400x300?text='.urlencode($this->name);
    }

    public function hasUsableImage(): bool
    {
        return $this->imageUrls() !== [];
    }

    /**
     * Return every usable image URL, retaining the stored gallery order.
     *
     * @return list<string>
     */
    public function imageUrls(): array
    {
        $urls = [];

        foreach ($this->imagePaths() as $path) {
            $url = $this->imageUrlFor($path);

            if ($url !== null) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * Return stored image values while accepting both legacy scalars and JSON galleries.
     *
     * @return list<string>
     */
    public function imagePaths(): array
    {
        if (! is_string($this->image) || trim($this->image) === '') {
            return [];
        }

        $decoded = json_decode($this->image, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_is_list($decoded)) {
            return array_values(array_filter(
                $decoded,
                static fn ($path) => is_string($path) && trim($path) !== '',
            ));
        }

        return [$this->image];
    }

    public function imageUrlFor(string $path): ?string
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) ? $path : null;
        }

        if (! Str::startsWith($path, 'products/')
            || str_contains($path, '\\')
            || in_array('..', explode('/', $path), true)) {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            return $disk->exists($path) ? $disk->url($path) : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
