<?php

namespace App\Models;

use App\Jobs\ResizeProductImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'variant_id', 'path', 'alt', 'sort_order', 'is_primary'];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Make WebP copies in 300 / 800 / 1600 px in the background (ARCHITECTURE.md §7.2).
        static::saved(function (ProductImage $image) {
            if ($image->wasChanged('path') || $image->wasRecentlyCreated) {
                ResizeProductImage::dispatch($image->path);
            }
        });

        // Only one primary image per product.
        static::saving(function (ProductImage $image) {
            if ($image->is_primary && $image->product_id) {
                static::where('product_id', $image->product_id)
                    ->when($image->exists, fn ($q) => $q->whereKeyNot($image->getKey()))
                    ->update(['is_primary' => false]);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /** URL of a resized WebP copy, falling back to the original. */
    public function sizeUrl(int $width): string
    {
        $resized = ResizeProductImage::pathFor($this->path, $width);

        return Storage::disk('public')->exists($resized)
            ? Storage::disk('public')->url($resized)
            : $this->url;
    }
}
