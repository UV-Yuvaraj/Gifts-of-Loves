<?php

namespace App\Support;

use App\Models\Coupon;

/** Totals for a cart, worked out by PriceCalculator::cart(). */
final class CartTotals
{
    /**
     * @param  array<int, array<string, mixed>>  $lines  item, unit_price, extras, qty, gross, auto, auto_label, coupon, tax_rate, tax, net
     */
    public function __construct(
        public readonly array $lines,
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly ?Coupon $coupon,
        public readonly float $couponDiscount,
        public readonly ?string $couponMessage,
        public readonly float $shipping,
        public readonly ?float $freeShippingGap,
        public readonly float $tax,
        public readonly bool $taxInclusive,
        public readonly float $codFee,
        public readonly float $openBoxFee,
        public readonly float $grandTotal,
        public readonly int $count,
    ) {}

    public function savings(): float
    {
        return round($this->discount + $this->couponDiscount, 2);
    }

    public function isEmpty(): bool
    {
        return $this->count === 0;
    }
}
