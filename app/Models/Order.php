<?php

namespace App\Models;

use App\Enums\FieldType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use LogsAdminActivity;

    protected $fillable = [
        'order_number', 'user_id', 'status', 'subtotal', 'discount_total', 'coupon_code', 'coupon_discount',
        'shipping_total', 'tax_total', 'grand_total', 'payment_method', 'payment_status',
        'shipping_address', 'billing_address', 'customer_note', 'admin_note',
        'placed_at', 'delivered_at', 'cancelled_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'shipping_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'placed_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // GOL-2026-000123
        static::created(function (Order $order) {
            if (blank($order->order_number)) {
                $order->order_number = sprintf('GOL-%s-%06d', ($order->placed_at ?? now())->format('Y'), $order->id);
                $order->saveQuietly();
            }
        });
    }

    // ── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function personalizations(): HasManyThrough
    {
        return $this->hasManyThrough(OrderItemPersonalization::class, OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest('shipped_at');
    }

    public function latestShipment(): HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }

    public function couponRedemption(): HasOne
    {
        return $this->hasOne(CouponRedemption::class);
    }

    // ── Scopes ───────────────────────────────────────────────────

    public function scopeStatus(Builder $query, OrderStatus|array $status): Builder
    {
        return $query->whereIn('status', collect(is_array($status) ? $status : [$status])->map->value);
    }

    /** Orders that count as sales (paid and not cancelled). */
    public function scopeEarning(Builder $query): Builder
    {
        return $query->whereIn('status', collect(OrderStatus::revenue())->map->value);
    }

    // ── Helpers ──────────────────────────────────────────────────

    public function getCustomerNameAttribute(): string
    {
        return $this->shipping_address['name'] ?? $this->user?->name ?? 'Guest';
    }

    public function getCustomerPhoneAttribute(): ?string
    {
        return $this->shipping_address['phone'] ?? $this->user?->phone;
    }

    public function getShippingAddressLineAttribute(): string
    {
        $a = $this->shipping_address ?? [];

        return collect([$a['line1'] ?? null, $a['line2'] ?? null, $a['landmark'] ?? null, $a['city'] ?? null, trim(($a['state'] ?? '').' '.($a['pincode'] ?? ''))])
            ->filter()->implode(', ');
    }

    public function hasPhotos(): bool
    {
        return $this->personalizations
            ->contains(fn ($p) => $p->type === FieldType::Photo && filled($p->file_paths));
    }

    public function photoCount(): int
    {
        return $this->personalizations
            ->filter(fn ($p) => $p->type === FieldType::Photo)
            ->sum(fn ($p) => count($p->file_paths ?? []));
    }

    /** Required photo fields that are still empty. */
    public function isMissingPhotos(): bool
    {
        return $this->personalizations->contains(fn ($p) => $p->type === FieldType::Photo
            && $p->is_required
            && count($p->file_paths ?? []) < max(1, (int) $p->min_files));
    }

    public function amountRefunded(): float
    {
        return (float) $this->refunds->whereIn('status', ['processed', 'pending'])->sum('amount');
    }

    public function refundableAmount(): float
    {
        return max(0, (float) $this->grand_total - $this->amountRefunded());
    }

    /** When did the order first reach each status? (for the journey timeline) */
    public function statusTimes(): array
    {
        return $this->statusHistory
            ->groupBy(fn ($h) => $h->to_status->value)
            ->map(fn ($rows) => $rows->first()->created_at)
            ->all();
    }
}
