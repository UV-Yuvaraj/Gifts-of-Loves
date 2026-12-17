<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Jobs\ResizeProductImage;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use GeneratesSlug, LogsAdminActivity;

    protected $fillable = [
        'name', 'slug', 'sku', 'short_description', 'description', 'primary_category_id',
        'price', 'compare_at_price', 'cost_price', 'gst_rate', 'weight_grams', 'dimensions',
        'is_made_to_order', 'production_days', 'track_stock', 'stock_qty', 'allow_cod',
        'open_box_allowed', 'open_box_fee',
        'is_featured', 'status', 'seo_title', 'seo_description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'dimensions' => 'array',
        'is_made_to_order' => 'boolean',
        'track_stock' => 'boolean',
        'allow_cod' => 'boolean',
        'open_box_allowed' => 'boolean',
        'open_box_fee' => 'decimal:2',
        'is_featured' => 'boolean',
        'status' => ProductStatus::class,
        'avg_rating' => 'decimal:2',
    ];

    protected $attributes = [
        'status' => 'draft',
        'gst_rate' => 12,
        'track_stock' => true,
        'stock_qty' => 0,
    ];

    // ── Relationships ────────────────────────────────────────────

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class, 'collection_product', 'product_id', 'collection_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function personalizationFields(): HasMany
    {
        return $this->hasMany(PersonalizationField::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('track_stock', true)
            ->where('is_made_to_order', false)
            ->where('stock_qty', '<=', (int) Setting::get('low_stock_threshold', 5));
    }

    // ── Helpers ──────────────────────────────────────────────────

    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->compare_at_price || (float) $this->compare_at_price <= (float) $this->price) {
            return null;
        }

        return (int) round((1 - $this->price / $this->compare_at_price) * 100);
    }

    public function getMarginPercentAttribute(): ?int
    {
        if (! $this->cost_price || (float) $this->price <= 0) {
            return null;
        }

        return (int) round((($this->price - $this->cost_price) / $this->price) * 100);
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && ! $this->is_made_to_order
            && $this->stock_qty <= (int) Setting::get('low_stock_threshold', 5);
    }

    public function hasPhotoPersonalization(): bool
    {
        return $this->personalizationFields->contains(fn ($f) => $f->type === \App\Enums\FieldType::Photo);
    }

    public function stockLabel(): string
    {
        return match (true) {
            $this->is_made_to_order => 'Made to order · '.($this->production_days ?? 3).'d',
            ! $this->track_stock => 'Always available',
            $this->stock_qty <= 0 => 'Out of stock',
            default => $this->stock_qty.' in stock',
        };
    }
}
