<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 4×6, Wood, With box… */
class AttributeValue extends Model
{
    protected $fillable = ['attribute_id', 'value', 'sort_order'];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    /** "Size: 6×8" */
    public function getFullLabelAttribute(): string
    {
        return ($this->attribute?->name ? $this->attribute->name.': ' : '').$this->value;
    }
}
