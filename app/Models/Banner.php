<?php

namespace App\Models;

use App\Enums\BannerPosition;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['title', 'subtitle', 'button_text', 'image', 'mobile_image', 'link', 'position', 'sort_order', 'starts_at', 'ends_at', 'is_active'];

    protected $casts = [
        'position' => BannerPosition::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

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
