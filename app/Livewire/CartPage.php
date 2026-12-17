<?php

namespace App\Livewire;

use App\Livewire\Concerns\AppliesCoupons;
use App\Models\CartItem;
use App\Services\CartService;
use App\Services\Catalog;
use App\Services\PriceCalculator;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use RuntimeException;

/** The cart page: items, quantities, coupon, totals (all prices from PriceCalculator). */
class CartPage extends Component
{
    use AppliesCoupons;

    public function updateQty(int $itemId, int $qty, CartService $cart): void
    {
        $item = CartItem::with('product', 'variant')->find($itemId);

        if (! $item) {
            return;
        }

        try {
            $cart->updateQty($item, $qty);
        } catch (RuntimeException $e) {
            $this->dispatch('toast', title: $e->getMessage(), type: 'error');
        }

        $this->dispatch('cart-updated');
    }

    public function remove(int $itemId, CartService $cart): void
    {
        $item = CartItem::with('personalizations')->find($itemId);

        if ($item && $cart->owns($item)) {
            $name = $item->product?->name;
            $cart->remove($item);
            $this->dispatch('cart-updated');
            $this->dispatch('toast', title: 'Removed from your cart', body: $name);
        }
    }

    public function render(CartService $cart, PriceCalculator $prices, Catalog $catalog)
    {
        $current = $cart->current();
        $current?->load(['items' => fn ($q) => $q->latest('id'), 'items.product.images', 'items.variant.attributeValues', 'items.personalizations.field', 'coupon']);
        $totals = $current ? $prices->cart($current, auth('web')->user(), session('shop.pincode')) : null;

        // A coupon that stopped working (cart changed, expired…) is taken off quietly with a note.
        if ($current?->coupon && $totals?->couponMessage) {
            $current->update(['coupon_id' => null]);
            $this->addError('code', $current->coupon->code.' was removed: '.$totals->couponMessage);
        }

        return view('livewire.cart-page', [
            'cart' => $current,
            'totals' => $totals,
            'checkoutUrl' => Route::has('checkout') ? route('checkout') : null,
            'suggestions' => (! $totals || $totals->isEmpty()) ? $catalog->bestSellers(8) : collect(),
        ]);
    }
}
