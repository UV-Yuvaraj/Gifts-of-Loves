<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItemPersonalization extends Model
{
    protected $fillable = ['cart_item_id', 'field_id', 'value_text', 'file_paths'];

    protected $casts = [
        'file_paths' => 'array',
    ];

    public function cartItem(): BelongsTo
    {
        return $this->belongsTo(CartItem::class);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(PersonalizationField::class, 'field_id');
    }
}
