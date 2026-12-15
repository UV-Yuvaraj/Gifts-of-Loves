<?php

namespace App\Models;

use App\Enums\DiscountScope;
use App\Enums\DiscountType;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** "10% off all Keychains, 1–14 Feb", applied automatically (ARCHITECTURE.md §5.3 B). */
class AutoDiscount extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['name', 'type', 'value', 'scope', 'scope_ids', 'starts_at', 'ends_at', 'priority', 'is_active'];

    protected $casts = [
        'type' => DiscountType::class,
        'scope' => DiscountScope::class,
        'value' => 'decimal:2',
        'scope_ids' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function getStateAttribute(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->starts_at && $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at && $this->ends_at->isPast() => 'expired',
            default => 'active',
        };
    }
}
