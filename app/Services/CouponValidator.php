<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\User;

/** Is this coupon allowed for this customer and cart? (ARCHITECTURE.md §7.4) */
class CouponValidator
{
    /**
     * @param  array<int, array<string, mixed>>  $lines  lines from PriceCalculator (item, gross, auto…)
     */
    public function check(Coupon $coupon, ?User $user, array $lines, float $merchandise): CouponCheck
    {
        $fail = fn (string $message) => new CouponCheck(false, $message, []);

        if (! $coupon->is_active) {
            return $fail('This coupon isn’t active.');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return $fail('This coupon starts on '.$coupon->starts_at->format('j M').'.');
        }
        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            return $fail('This coupon has expired.');
        }
        if ($coupon->usage_limit && $coupon->times_used >= $coupon->usage_limit) {
            return $fail('This coupon has been fully used.');
        }
        if (! $user) {
            return $fail('Log in to use a coupon.');
        }
        if ($coupon->per_user_limit && $coupon->redemptions()->where('user_id', $user->id)->count() >= $coupon->per_user_limit) {
            return $fail('You’ve already used this coupon.');
        }
        if ($coupon->first_order_only && $user->orders()->whereIn('status', OrderStatus::revenue())->exists()) {
            return $fail('This coupon is for your first order only.');
        }
        if ($coupon->min_order_value && $merchandise < (float) $coupon->min_order_value) {
            return $fail('Add '.inr((float) $coupon->min_order_value - $merchandise, false).' more to use this coupon (min order '.inr($coupon->min_order_value, false).').');
        }

        $eligible = [];
        foreach ($lines as $i => $line) {
            $product = $line['item']->product;
            $onSale = $product->compare_at_price && (float) $product->compare_at_price > (float) $product->price;

            if ($coupon->exclude_sale_items && $onSale) {
                continue;
            }
            if (! $coupon->stackable_with_auto && $line['auto'] > 0) {
                continue;
            }
            if (! $coupon->appliesToProduct($product)) {
                continue;
            }
            $eligible[] = $i;
        }

        if (! $eligible) {
            return $fail('This coupon doesn’t cover the gifts in your cart.');
        }

        return new CouponCheck(true, null, $eligible);
    }
}
