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
        'placed_at', 'delivered_at', 'cancelled_at', 'expected_delivery_at',
        'delivery_partner_id', 'delivery_assignment', 'delivery_assigned_at',
        'open_box_delivery', 'open_box_fee', 'open_box_result',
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
        'delivery_assigned_at' => 'datetime',
        'expected_delivery_at' => 'date',
        'open_box_delivery' => 'boolean',
        'open_box_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        // GOL-2026-000123
        static::created(function (Order $order) {
            if (blank($order->order_number)) {
                $order->order_number = sprintf('GOL-%s-%06d', ($order->placed_at ?? now())->format('Y'), $order->id);
                $order->saveQuietly();
            }

            // Default flow: the rider who covers this pincode gets the order.
            if (! $order->delivery_partner_id) {
                app(\App\Services\DeliveryAssignmentService::class)->autoAssign($order);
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

    public function deliveryPartner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartner::class);
    }

    public function deliveryLogs(): HasMany
    {
        return $this->hasMany(DeliveryLog::class)->latest('id');
    }

    public function deliveryReview(): HasOne
    {
        return $this->hasOne(DeliveryReview::class);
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

    /** The promised date: set by the team / courier, otherwise worked out from the items. */
    public function getDeliverByAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->expected_delivery_at
            ?? $this->latestShipment?->expected_delivery_at
            ?? app(\App\Services\DeliveryDateService::class)->estimate($this);
    }

    /** "late" | "today" | "tomorrow" | "soon" | "later" | "delivered" | "closed" (cancelled, refunded, unpaid…) */
    public function deliverByState(): string
    {
        if ($this->delivered_at) {
            return 'delivered';
        }

        if (in_array($this->status, [OrderStatus::Cancelled, OrderStatus::Refunded, OrderStatus::PaymentFailed, OrderStatus::PendingPayment], true)) {
            return 'closed';
        }

        $days = (int) today()->diffInDays($this->deliver_by->copy()->startOfDay(), false);

        return match (true) {
            $days < 0 => 'late',
            $days === 0 => 'today',
            $days === 1 => 'tomorrow',
            $days <= 3 => 'soon',
            default => 'later',
        };
    }

    /** Gifts in this order that must not be opened at the door. */
    public function openBoxBlockers(): \Illuminate\Support\Collection
    {
        $this->loadMissing('items.product');

        return $this->items
            ->filter(fn ($item) => ! $item->product?->open_box_allowed)
            ->map(fn ($item) => $item->product_name ?? $item->product?->name ?? 'A gift')
            ->values();
    }

    /** Open-box is offered only when the store allows it and every gift in the order does. */
    public function openBoxAvailable(): bool
    {
        return Setting::get('open_box_enabled') == '1'
            && $this->items()->exists()
            && $this->openBoxBlockers()->isEmpty();
    }

    /** One parcel, one opening: the highest fee among the gifts, falling back to the store fee. */
    public function openBoxDefaultFee(): float
    {
        $this->loadMissing('items.product');
        $store = (float) Setting::get('open_box_fee', 0);

        return (float) $this->items
            ->map(fn ($item) => $item->product?->open_box_fee !== null ? (float) $item->product->open_box_fee : $store)
            ->max() ?: 0;
    }

    public function getShippingPincodeAttribute(): ?string
    {
        return $this->shipping_address['pincode'] ?? null;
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
