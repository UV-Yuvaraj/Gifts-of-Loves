<?php

namespace App\Models;

use App\Enums\CollectionType;
use App\Models\Concerns\GeneratesSlug;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A curated or rule-based set of products, e.g. "Valentine's Day Edition"
 * or "Under ₹299" (table: collections).
 */
class ProductCollection extends Model
{
    use GeneratesSlug, LogsAdminActivity;

    protected $table = 'collections';

    protected $fillable = ['name', 'slug', 'description', 'type', 'rules', 'banner_image', 'starts_at', 'ends_at', 'is_active', 'sort_order'];

    protected $casts = [
        'type' => CollectionType::class,
        'rules' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_product', 'collection_id', 'product_id')
            ->withPivot('sort_order');
    }

    /** Products in this collection: hand-picked, or matched by the rules. */
    public function resolveProducts(): Builder
    {
        if ($this->type !== CollectionType::Rule) {
            return Product::query()->whereIn('id', $this->products()->select('products.id'));
        }

        $rules = $this->rules ?? [];

        return Product::query()
            ->when(filled($rules['price_lte'] ?? null), fn ($q) => $q->where('price', '<=', $rules['price_lte']))
            ->when(filled($rules['price_gte'] ?? null), fn ($q) => $q->where('price', '>=', $rules['price_gte']))
            ->when(filled($rules['category_ids'] ?? null), fn ($q) => $q->where(fn ($q) => $q
                ->whereIn('primary_category_id', $rules['category_ids'])
                ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $rules['category_ids']))))
            ->when(filled($rules['new_within_days'] ?? null), fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $rules['new_within_days'])))
            ->when($rules['on_sale'] ?? false, fn ($q) => $q->whereColumn('compare_at_price', '>', 'price'))
            ->when($rules['featured'] ?? false, fn ($q) => $q->where('is_featured', true));
    }

    public function isLive(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }
}
