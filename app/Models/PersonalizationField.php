<?php

namespace App\Models;

use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Name on bracelet", "Photos for the album"… (ARCHITECTURE.md §7.3) */
class PersonalizationField extends Model
{
    protected $fillable = ['product_id', 'label', 'type', 'help_text', 'is_required', 'max_length', 'min_files', 'max_files', 'options', 'sort_order'];

    protected $casts = [
        'type' => FieldType::class,
        'is_required' => 'boolean',
        'options' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
