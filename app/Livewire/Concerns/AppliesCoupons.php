<?php

namespace App\Livewire\Concerns;

use App\Models\Coupon;
use App\Services\CartService;
use App\Services\PriceCalculator;
use Illuminate\Support\Facades\RateLimiter;

/** Apply / remove a coupon on the visitor's cart (used by the cart and checkout pages). */
trait AppliesCoupons
{
    public string $code = '';

    public function applyCoupon(CartService $cart, PriceCalculator $prices): void
    {
        $this->resetErrorBag('code');
        $user = auth('web')->user();
        $code = strtoupper(trim($this->code));

        if (strlen($code) > 40) {
            $this->addError('code', 'That code doesn’t look right.');

            return;
        }

        if (! $user) {
            $this->addError('code', 'Log in to use a coupon.');

            return;
        }

        $key = 'coupon:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 8)) {
            $this->addError('code', 'Too many tries. Please wait a minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $coupon = $code !== '' ? Coupon::where('code', $code)->first() : null;
        $current = $cart->current();

        if (! $coupon || ! $current) {
            $this->addError('code', 'That code doesn’t exist. Check the spelling?');

            return;
        }

        $totals = $prices->cart($current, $user, $this->couponPincode(), coupon: $coupon);

        if ($totals->couponMessage) {
            $this->addError('code', $totals->couponMessage);

            return;
        }

        $current->update(['coupon_id' => $coupon->id]);
        $this->code = '';
        $this->dispatch('toast', title: $coupon->code.' applied 🎉', body: $totals->couponDiscount > 0 ? 'You save '.inr($totals->couponDiscount, false).' more.' : $coupon->summary);
    }

    public function removeCoupon(CartService $cart): void
    {
        $cart->current()?->update(['coupon_id' => null]);
    }

    protected function couponPincode(): ?string
    {
        return session('shop.pincode');
    }
}
