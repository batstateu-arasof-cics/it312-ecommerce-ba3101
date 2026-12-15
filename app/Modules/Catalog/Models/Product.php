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
        return $this->usableImageUrl()
            ?? 'https://placehold.co/400x300?text='.urlencode($this->name);
    }

    public function hasUsableImage(): bool
    {
        return $this->usableImageUrl() !== null;
    }

    private function usableImageUrl(): ?string
    {
        if (! is_string($this->image) || trim($this->image) === '') {
            return null;
        }

        if (filter_var($this->image, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($this->image, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) ? $this->image : null;
        }

        if (! Str::startsWith($this->image, 'products/')
            || str_contains($this->image, '\\')
            || in_array('..', explode('/', $this->image), true)) {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            return $disk->exists($this->image) ? $disk->url($this->image) : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
