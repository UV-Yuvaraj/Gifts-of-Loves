<?php

namespace App\Models;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Coupon extends Model
{
    use LogsAdminActivity;

    protected $fillable = [
        'code', 'description', 'type', 'value', 'max_discount', 'min_order_value', 'starts_at', 'ends_at',
        'usage_limit', 'per_user_limit', 'first_order_only', 'applies_to', 'exclude_sale_items',
        'stackable_with_auto', 'is_active',
    ];

    protected $casts = [
        'type' => CouponType::class,
        'applies_to' => CouponAppliesTo::class,
        'value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'first_order_only' => 'boolean',
        'exclude_sale_items' => 'boolean',
        'stackable_with_auto' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'applies_to' => 'all',
    ];

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value ? Str::upper(trim($value)) : $value);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'coupon_category');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class, 'coupon_collection', 'coupon_id', 'collection_id');
    }

    /** Does this coupon cover the product? (Collections are checked live, so rule-based ones stay current.) */
    public function appliesToProduct(Product $product): bool
    {
        return match ($this->applies_to) {
            CouponAppliesTo::Products => $this->products()->whereKey($product->getKey())->exists(),
            CouponAppliesTo::Categories => $this->categories()
                ->where(fn ($query) => $query->whereKey($product->primary_category_id)->orWhereIn('categories.id', $product->categories()->select('categories.id')))
                ->exists(),
            CouponAppliesTo::Collections => $this->collections->contains(
                fn (ProductCollection $collection) => $collection->isLive() && $collection->resolveProducts()->whereKey($product->getKey())->exists()
            ),
            default => true,
        };
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** active | scheduled | expired | used_up | off */
    public function getStateAttribute(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at && $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at && $this->ends_at->isPast() => 'expired',
            $this->usage_limit && $this->times_used >= $this->usage_limit => 'used_up',
            default => 'active',
        };
    }

    /** "20% off, up to ₹200" */
    public function getSummaryAttribute(): string
    {
        $text = match ($this->type) {
            CouponType::Percent => rtrim(rtrim((string) $this->value, '0'), '.').'% off',
            CouponType::Fixed => inr($this->value, false).' off',
            CouponType::FreeShipping => 'Free shipping',
            default => '',
        };

        if ($this->type === CouponType::Percent && $this->max_discount) {
            $text .= ', up to '.inr($this->max_discount, false);
        }

        if ($this->min_order_value) {
            $text .= ' · min '.inr($this->min_order_value, false);
        }

        return $text;
    }
}
