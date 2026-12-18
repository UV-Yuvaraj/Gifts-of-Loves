@php use App\Enums\FieldType; @endphp

<div>
    @if (! $totals || $totals->isEmpty())
        {{-- ── Empty ──────────────────────────────────────────── --}}
        <div class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-rose-100 via-cream-50 to-gold-100 px-6 py-20 text-center">
            <div class="paper absolute inset-0 opacity-70"></div>
            <div class="relative">
                <div class="mx-auto grid h-28 w-28 animate-float place-items-center rounded-full bg-white shadow-lift">
                    <x-heroicon-o-shopping-bag class="h-12 w-12 text-rose-400" />
                </div>
                <h1 class="mt-8 font-display text-4xl font-semibold">Your cart is <em class="text-rose-600">waiting</em> for love</h1>
                <p class="mx-auto mt-3 max-w-md text-plum-900/65">Pick something that'll make them smile. We'll do the making, wrapping and delivering.</p>
                <a href="{{ route('home') }}" class="btn-primary btn-lg mt-8">Start gifting <x-heroicon-m-arrow-right class="h-5 w-5" /></a>
            </div>
        </div>
        @if ($suggestions->isNotEmpty())
            <section class="mt-16">
                <x-shop.heading eyebrow="Most gifted" title="Need a little <em>inspiration?</em>" />
                <x-shop.rail :products="$suggestions" />
            </section>
        @endif
    @else
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Almost theirs</p>
                <h1 class="title mt-1">Your cart <span class="text-plum-900/35">· {{ $totals->count }}</span></h1>
            </div>
            <a href="{{ route('home') }}" class="link text-sm">Continue shopping</a>
        </div>

        {{-- Free delivery progress --}}
        @if ($totals->freeShippingGap)
            @php $threshold = $totals->freeShippingGap + ($totals->subtotal - $totals->discount - $totals->couponDiscount); $pct = min(100, round(($threshold - $totals->freeShippingGap) / max(1, $threshold) * 100)); @endphp
            <div class="mt-6 rounded-3xl bg-white p-5 shadow-card">
                <p class="flex items-center gap-2 text-sm font-semibold"><x-heroicon-o-truck class="h-5 w-5 text-rose-500" /> Add {{ inr($totals->freeShippingGap, false) }} more for <span class="text-emerald-600">free delivery</span></p>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-cream-200">
                    <div class="relative h-full rounded-full bg-gradient-to-r from-rose-400 via-rose-500 to-gold-400 transition-all duration-700" style="width: {{ $pct }}%">
                        <span class="absolute -right-1 top-1/2 h-4 w-4 -translate-y-1/2 rounded-full bg-white shadow ring-2 ring-rose-500"></span>
                    </div>
                </div>
            </div>
        @elseif ($totals->shipping == 0)
            <div class="mt-6 flex items-center gap-2 rounded-3xl bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-100">
                <x-heroicon-s-check-badge class="h-5 w-5" /> Yay! Your order ships free.
            </div>
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            {{-- ── Items ─────────────────────────────────────────── --}}
            <ul class="space-y-4 lg:col-span-8" role="list">
                @foreach ($totals->lines as $line)
                    @php
                        $item = $line['item'];
                        $product = $item->product;
                        $image = $product->images->sortByDesc('is_primary')->first();
                    @endphp
                    {{-- Optimistic: quantity and remove change at once; prices wait for the server (cartLine in app.js). --}}
                    <li wire:key="line-{{ $item->id }}" x-data="cartLine({{ $item->id }})" data-qty="{{ $line['qty'] }}"
                        x-show="! removed" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 scale-95"
                        class="card relative flex gap-4 p-4 sm:gap-6 sm:p-5">
                        <a href="{{ route('product', $product) }}" class="h-28 w-24 shrink-0 overflow-hidden rounded-2xl bg-cream-200 sm:h-36 sm:w-32">
                            <img src="{{ $image ? $image->sizeUrl(300) : asset('images/placeholder-gift.svg') }}" alt="" class="h-full w-full object-cover" @if ($loop->index >= 3) loading="lazy" decoding="async" @endif>
                        </a>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('product', $product) }}" class="font-semibold leading-snug hover:text-rose-600">{{ $product->name }}</a>
                                    @if ($item->variant)
                                        <p class="mt-0.5 text-xs text-plum-900/55">{{ $item->variant->label }}</p>
                                    @endif
                                </div>
                                <button type="button" @click="remove()" class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-plum-900/40 hover:bg-rose-50 hover:text-rose-600" aria-label="Remove {{ $product->name }}">
                                    <x-heroicon-o-trash class="h-5 w-5" />
                                </button>
                            </div>

                            @if ($item->personalizations->isNotEmpty())
                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                    @foreach ($item->personalizations as $p)
                                        @if ($p->field?->type === FieldType::Photo)
                                            <span class="flex items-center gap-1">
                                                @foreach (array_slice($p->file_paths ?? [], 0, 4) as $i => $path)
                                                    <img src="{{ route('cart.photo', [$p, $i]) }}" alt="Your photo" class="h-9 w-9 rounded-lg object-cover ring-2 ring-white" loading="lazy" decoding="async">
                                                @endforeach
                                                @if (count($p->file_paths ?? []) > 4)<span class="text-xs font-semibold text-plum-900/50">+{{ count($p->file_paths) - 4 }}</span>@endif
                                            </span>
                                        @elseif (filled($p->value_text))
                                            <span class="inline-flex max-w-full items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-xs text-rose-800">
                                                <span class="text-rose-500">{{ $p->field?->label ?? 'Note' }}:</span>
                                                <span class="truncate font-semibold">{{ $p->value_text }}</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-3">
                                <div class="flex items-center rounded-full bg-cream-100 p-0.5">
                                    <button type="button" @click="change(-1)" class="grid h-8 w-8 place-items-center rounded-full hover:bg-white" aria-label="Fewer"><x-heroicon-m-minus class="h-3.5 w-3.5" /></button>
                                    <span class="w-7 text-center text-sm font-semibold tabular-nums" x-text="qty" aria-live="polite">{{ $line['qty'] }}</span>
                                    <button type="button" @click="change(1)" class="grid h-8 w-8 place-items-center rounded-full hover:bg-white" aria-label="More"><x-heroicon-m-plus class="h-3.5 w-3.5" /></button>
                                </div>
                                <div class="text-right transition-opacity" :class="pending && 'opacity-40'">
                                    @if ($line['auto'] > 0)
                                        <p class="text-xs text-plum-900/40 line-through">{{ inr($line['gross'], false) }}</p>
                                        <p class="font-display text-lg font-semibold">{{ inr($line['gross'] - $line['auto']) }}</p>
                                        <p class="text-[0.7rem] font-semibold text-emerald-600">{{ $line['auto_label'] }}</p>
                                    @else
                                        <p class="font-display text-lg font-semibold">{{ inr($line['gross']) }}</p>
                                        @if ($line['qty'] > 1)<p class="text-[0.7rem] text-plum-900/45">{{ inr($line['unit_price'], false) }} each</p>@endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach

                <li class="flex items-center gap-3 rounded-3xl border-2 border-dashed border-rose-200 px-5 py-4 text-sm text-plum-900/65">
                    <x-heroicon-o-gift class="h-6 w-6 shrink-0 text-rose-400" />
                    Every order is gift-wrapped with a handwritten-style note card, free. Add your message at checkout.
                </li>
            </ul>

            {{-- ── Summary ───────────────────────────────────────── --}}
            <aside class="lg:col-span-4">
                <div class="card sticky top-36 p-6 transition-opacity" wire:loading.class="opacity-60" wire:target="updateQty, remove">
                    <p class="font-display text-xl font-semibold">Order summary</p>

                    {{-- Coupon --}}
                    <div class="mt-5">
                        @if ($totals->coupon)
                            <div class="flex items-center justify-between gap-3 rounded-2xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-100">
                                <span class="flex items-center gap-2 text-sm"><x-heroicon-s-ticket class="h-5 w-5 text-emerald-600" />
                                    <span><span class="font-bold tracking-wide text-emerald-700">{{ $totals->coupon->code }}</span><span class="block text-xs text-emerald-700/70">{{ $totals->coupon->summary }}</span></span>
                                </span>
                                <button type="button" wire:click="removeCoupon" class="text-xs font-semibold text-plum-900/50 hover:text-rose-600">Remove</button>
                            </div>
                        @elseif (auth('web')->check())
                            <form wire:submit="applyCoupon" class="flex gap-2">
                                <label for="coupon" class="sr-only">Coupon code</label>
                                <input id="coupon" wire:model="code" maxlength="40" autocomplete="off" placeholder="Coupon code" class="input flex-1 uppercase tracking-wider placeholder:normal-case placeholder:tracking-normal">
                                <button class="btn-dark btn-sm" wire:loading.attr="disabled" wire:target="applyCoupon">Apply</button>
                            </form>
                        @else
                            <a href="{{ Route::has('login') ? route('login', ['next' => route('cart')]) : '#' }}" class="flex items-center gap-2 rounded-2xl bg-cream-100 px-4 py-3 text-sm font-medium hover:bg-cream-200">
                                <x-heroicon-o-ticket class="h-5 w-5 text-rose-500" /> Have a coupon? <span class="link">Log in to use it</span>
                            </a>
                        @endif
                        @error('code') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <dl class="mt-6 space-y-3 text-sm">
                        <div class="flex justify-between"><dt class="text-plum-900/65">Subtotal</dt><dd class="font-semibold">{{ inr($totals->subtotal) }}</dd></div>
                        @if ($totals->discount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>Offers</dt><dd class="font-semibold">− {{ inr($totals->discount) }}</dd></div>
                        @endif
                        @if ($totals->couponDiscount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>Coupon {{ $totals->coupon?->code }}</dt><dd class="font-semibold">− {{ inr($totals->couponDiscount) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-plum-900/65">Delivery</dt><dd class="font-semibold">{{ $totals->shipping > 0 ? inr($totals->shipping) : 'Free' }}</dd></div>
                        @unless ($totals->taxInclusive)
                            <div class="flex justify-between"><dt class="text-plum-900/65">GST</dt><dd class="font-semibold">{{ inr($totals->tax) }}</dd></div>
                        @endunless
                    </dl>

                    <div class="mt-5 flex items-end justify-between border-t border-dashed border-plum-900/15 pt-5">
                        <div>
                            <p class="text-sm font-semibold">Total</p>
                            <p class="text-xs text-plum-900/50">{{ $totals->taxInclusive ? 'Incl. GST of '.inr($totals->tax) : 'Incl. GST' }}</p>
                        </div>
                        <p class="font-display text-3xl font-semibold">{{ inr($totals->grandTotal) }}</p>
                    </div>
                    @if ($totals->savings() > 0)
                        <p class="mt-3 rounded-full bg-gold-100 px-4 py-2 text-center text-xs font-bold text-gold-700">You're saving {{ inr($totals->savings(), false) }} on this order ✨</p>
                    @endif

                    @if ($checkoutUrl)
                        <a href="{{ $checkoutUrl }}" class="btn-primary btn-lg mt-6 w-full">
                            <x-heroicon-m-lock-closed class="h-5 w-5" /> Checkout securely
                        </a>
                    @endif
                    <p class="mt-4 flex items-center justify-center gap-1.5 text-xs text-plum-900/50"><x-heroicon-m-shield-check class="h-4 w-4" /> UPI · Cards · Net banking · Wallets</p>
                </div>
            </aside>
        </div>
    @endif
</div>
