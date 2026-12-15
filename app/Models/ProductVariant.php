<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['product_id', 'sku', 'price', 'compare_at_price', 'stock_qty', 'is_active'];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'variant_attribute_value', 'variant_id', 'attribute_value_id');
    }

    /** "6×8 / Wood / With box" */
    public function getLabelAttribute(): string
    {
        return $this->attributeValues->pluck('value')->implode(' / ') ?: ($this->sku ?? 'Variant #'.$this->id);
    }
}
