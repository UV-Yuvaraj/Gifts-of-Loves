<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A delivery profile: one of our riders. Pincodes they cover get their orders automatically.
 * With "can_login" on, the rider signs in to /rider (phone + password) to update their orders.
 */
class DeliveryPartner extends Authenticatable implements FilamentUser, HasAvatar
{
    use LogsAdminActivity;

    protected $fillable = [
        'name', 'phone', 'email', 'photo', 'vehicle_type', 'vehicle_number',
        'is_active', 'can_login', 'password', 'notes', 'rating_avg', 'rating_count',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'can_login' => 'boolean',
        'password' => 'hashed',
        'last_login_at' => 'datetime',
        'rating_avg' => 'decimal:2',
        'rating_count' => 'integer',
    ];

    protected static function booted(): void
    {
        // Switched back on: pick up the orders that waited for their pincodes.
        static::updated(function (DeliveryPartner $rider) {
            if ($rider->wasChanged('is_active') && $rider->is_active) {
                app(\App\Services\DeliveryAssignmentService::class)->assignWaitingOrders($rider);
            }
        });
    }

    /** Stored as 10 digits so "98420 12345", "+91 9842012345" all sign in. */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => static::normalisePhone($value));
    }

    public static function normalisePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'rider' && $this->is_active && $this->can_login && filled($this->password);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->photo_url;
    }

    public const VEHICLES = ['Bike', 'Scooter', 'Bicycle', 'Auto', 'Van', 'On foot'];

    public function pincodes(): HasMany
    {
        return $this->hasMany(DeliveryPincode::class)->orderBy('pincode');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DeliveryLog::class)->latest('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DeliveryReview::class)->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Orders still on the road with this rider. */
    public function openOrders(): HasMany
    {
        return $this->orders()->whereIn('status', [
            OrderStatus::Confirmed, OrderStatus::WaitingForPhotos, OrderStatus::BeingMade,
            OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::OutForDelivery,
        ]);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    public function refreshRating(): void
    {
        $this->forceFill([
            'rating_avg' => round((float) $this->reviews()->avg('rating'), 2),
            'rating_count' => $this->reviews()->count(),
        ])->saveQuietly();
    }

    /** Whose turf is this pincode? */
    public static function forPincode(?string $pincode): ?self
    {
        $pincode = preg_replace('/\D+/', '', (string) $pincode);

        if (strlen($pincode) !== 6) {
            return null;
        }

        return static::active()
            ->whereHas('pincodes', fn (Builder $query) => $query->where('pincode', $pincode))
            ->first();
    }
}
