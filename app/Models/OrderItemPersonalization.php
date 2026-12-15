<?php

namespace App\Models;

use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Names, texts and private photo paths the customer gave for an item. */
class OrderItemPersonalization extends Model
{
    protected $fillable = ['order_item_id', 'field_label', 'type', 'is_required', 'min_files', 'value_text', 'file_paths'];

    protected $casts = [
        'type' => FieldType::class,
        'is_required' => 'boolean',
        'file_paths' => 'array',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** Admin-only URL that streams a private photo. */
    public function photoUrl(int $index): string
    {
        return route('admin.order-photo', ['personalization' => $this->id, 'index' => $index]);
    }
}
