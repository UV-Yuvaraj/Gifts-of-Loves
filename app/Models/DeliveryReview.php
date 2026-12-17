<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How the customer rated the delivery (separate from the product review). */
class DeliveryReview extends Model
{
    use LogsAdminActivity;

    protected $fillable = ['order_id', 'delivery_partner_id', 'user_id', 'rating', 'comment'];

    protected $casts = [
        'rating' => 'integer',
    ];

    protected static function booted(): void
    {
        $refresh = fn (DeliveryReview $review) => $review->partner?->refreshRating();

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartner::class, 'delivery_partner_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
