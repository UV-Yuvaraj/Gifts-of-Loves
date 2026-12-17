<?php

namespace App\Livewire;

use App\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

/** The cart icon in the header; bumps when something is added. */
class CartCount extends Component
{
    public int $count = 0;

    public bool $bump = false;

    public function mount(CartService $cart): void
    {
        $this->count = $cart->count();
    }

    #[On('cart-updated')]
    public function refreshCount(CartService $cart): void
    {
        $cart->forget();
        $new = $cart->count();
        $this->bump = $new > $this->count;
        $this->count = $new;
    }

    public function render()
    {
        return <<<'BLADE'
            <a href="{{ route('cart') }}" class="icon-btn" aria-label="Cart, {{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }}" title="Your cart">
                <x-heroicon-o-shopping-bag class="h-6 w-6" />
                @if ($count > 0)
                    <span wire:key="c{{ $count }}" @class(['absolute right-0.5 top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[0.65rem] font-bold text-white ring-2 ring-white', 'animate-pop' => $bump])>{{ $count > 99 ? '99+' : $count }}</span>
                @endif
            </a>
        BLADE;
    }
}
