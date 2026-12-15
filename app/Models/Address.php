<?php

namespace App\Models;

use App\Enums\AddressType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['user_id', 'name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state', 'pincode', 'type', 'is_default'];

    protected $casts = [
        'type' => AddressType::class,
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Snapshot copied into an order, so later edits don't change old orders. */
    public function toSnapshot(): array
    {
        return $this->only(['name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state', 'pincode']);
    }

    public function getOneLineAttribute(): string
    {
        return collect([$this->line1, $this->line2, $this->landmark, $this->city, $this->state.' '.$this->pincode])->filter()->implode(', ');
    }
}
