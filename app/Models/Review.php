<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['product_id', 'user_id', 'order_item_id', 'rating', 'title', 'body', 'images', 'status'];

    protected $casts = [
        'images' => 'array',
        'status' => ReviewStatus::class,
    ];

    protected static function booted(): void
    {
        // Keep the product's average rating up to date with approved reviews.
        $refresh = function (Review $review) {
            $product = $review->product;

            if (! $product) {
                return;
            }

            $approved = $product->reviews()->where('status', ReviewStatus::Approved);
            $product->forceFill([
                'avg_rating' => round((float) $approved->avg('rating'), 2),
                'review_count' => $approved->count(),
            ])->saveQuietly();
        };

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
