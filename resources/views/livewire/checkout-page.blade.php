@php use App\Enums\FieldType; @endphp

<div x-data="{ note: @entangle('giftMessage'), from: @entangle('giftFrom') }">
    @if (! $totals || $totals->isEmpty())
        <div class="card px-6 py-16 text-center">
            <p class="font-display text-3xl font-semibold">Your cart is empty</p>
            <a href="{{ route('home') }}" class="btn-primary mt-6">Find a gift</a>
        </div>
    @else
        {{-- ── Progress ─────────────────────────────────────────── --}}
        <ol class="mx-auto flex max-w-2xl items-center text-xs font-semibold sm:text-sm" aria-label="Checkout steps">
            @foreach ([['Cart', 'done'], ['Details', 'now'], ['Payment', 'next'], ['Done', 'next']] as $i => [$label, $state])
                <li class="flex items-center {{ $loop->last ? '' : 'flex-1' }}">
                    <span class="flex items-center gap-2 {{ $state === 'next' ? 'text-plum-900/40' : 'text-plum-900' }}">
                        <span class="grid h-8 w-8 place-items-center rounded-full {{ $state === 'done' ? 'bg-emerald-500 text-white' : ($state === 'now' ? 'bg-rose-600 text-white shadow-glow ring-4 ring-rose-100' : 'bg-white text-plum-900/40 ring-1 ring-plum-900/10') }}">
                            @if ($state === 'done') <x-heroicon-m-check class="h-4 w-4" /> @else {{ $i + 1 }} @endif
                        </span>
                        <span class="hidden sm:inline">{{ $label }}</span>
                    </span>
                    @unless ($loop->last)
                        <span class="mx-2 h-0.5 flex-1 rounded-full sm:mx-4 {{ $state === 'done' ? 'bg-emerald-400' : 'bg-plum-900/10' }}"></span>
                    @endunless
                </li>
            @endforeach
        </ol>

        <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-7">

                {{-- ── 1. Address ─────────────────────────────── --}}
                <section class="card p-6 sm:p-8" aria-labelledby="step-address">
                    <header class="flex items-center gap-4">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-rose-50 font-display text-xl font-semibold text-rose-600">1</span>
                        <div>
                            <h2 id="step-address" class="font-display text-2xl font-semibold">Where should it go?</h2>
                            <p class="text-sm text-plum-900/55">We'll hand it over with care.</p>
                        </div>
                    </header>

                    @if ($addresses->isNotEmpty())
                        {{-- Optimistic: the card is ticked at once (pickOne in app.js); delivery charge and totals follow from the server. --}}
                        <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Saved addresses"
                             x-data="pickOne(v => $wire.chooseAddress(Number(v)))" data-picked="{{ $addingAddress ? '' : $addressId }}">
                            @foreach ($addresses as $address)
                                @php $active = ! $addingAddress && $address->id === $addressId; @endphp
                                <button type="button" wire:key="addr-{{ $address->id }}" @click="pick({{ $address->id }})" role="radio" aria-checked="{{ $active ? 'true' : 'false' }}" :aria-checked="is({{ $address->id }})"
                                        class="group relative rounded-3xl bg-cream-50 p-5 text-left ring-1 ring-plum-900/10 transition aria-[checked=false]:hover:ring-rose-300 aria-checked:bg-rose-50/70 aria-checked:ring-2 aria-checked:ring-rose-500">
                                    <span class="flex items-center gap-2">
                                        <span class="grid h-8 w-8 place-items-center rounded-full bg-white text-plum-900/50 shadow-card group-aria-checked:bg-rose-600 group-aria-checked:text-white group-aria-checked:shadow-none">
                                            @switch($address->type?->value)
                                                @case('work') <x-heroicon-m-briefcase class="h-4 w-4" /> @break
                                                @case('other') <x-heroicon-m-map-pin class="h-4 w-4" /> @break
                                                @default <x-heroicon-m-home class="h-4 w-4" />
                                            @endswitch
                                        </span>
                                        <span class="font-semibold">{{ $address->name }}</span>
                                        @if ($address->is_default)
                                            <span class="rounded-full bg-gold-100 px-2 py-0.5 text-[0.65rem] font-bold uppercase tracking-wider text-gold-700">Default</span>
                                        @endif
                                    </span>
                                    <span class="mt-3 block text-sm leading-relaxed text-plum-900/65">{{ $address->one_line }}</span>
                                    <span class="mt-2 block text-xs font-medium text-plum-900/50">+91 {{ $address->phone }}</span>
                                    <span class="absolute right-4 top-4 grid h-6 w-6 scale-75 place-items-center rounded-full opacity-0 transition group-aria-checked:scale-100 group-aria-checked:bg-rose-600 group-aria-checked:text-white group-aria-checked:opacity-100"><x-heroicon-m-check class="h-4 w-4" /></span>
                                </button>
                            @endforeach

                            @unless ($addingAddress)
                                <button type="button" wire:click="newAddress" class="grid min-h-[9rem] place-items-center rounded-3xl border-2 border-dashed border-plum-900/15 p-5 text-sm font-semibold text-plum-900/60 transition hover:border-rose-300 hover:bg-rose-50/40 hover:text-rose-600">
                                    <span class="flex flex-col items-center gap-2"><x-heroicon-o-plus-circle class="h-7 w-7" /> Deliver somewhere else</span>
                                </button>
                            @endunless
                        </div>
                    @endif

                    @if ($addingAddress)
                        <div class="mt-6 rounded-3xl bg-cream-50 p-5 ring-1 ring-plum-900/5 sm:p-6" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'nearest' })">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold">New address</p>
                                @if ($addresses->isNotEmpty())
                                    <button type="button" wire:click="cancelNewAddress" class="text-sm font-semibold text-plum-900/50 hover:text-rose-600">Cancel</button>
                                @endif
                            </div>
                            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="a-name" class="field-label">Receiver's name</label>
                                    <input id="a-name" wire:model.blur="address.name" maxlength="80" autocomplete="name" class="input @error('address.name') input-error @enderror">
                                    @error('address.name') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="a-phone" class="field-label">Receiver's mobile</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-plum-900/50">+91</span>
                                        <input id="a-phone" wire:model.blur="address.phone" inputmode="numeric" maxlength="14" autocomplete="tel-national" class="input pl-14 @error('address.phone') input-error @enderror">
                                    </div>
                                    @error('address.phone') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="a-line1" class="field-label">House / flat, street</label>
                                    <input id="a-line1" wire:model.blur="address.line1" maxlength="160" autocomplete="address-line1" placeholder="12B, Rose Apartments, Gandhi Street" class="input @error('address.line1') input-error @enderror">
                                    @error('address.line1') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="a-line2" class="field-label">Area <span class="font-normal text-plum-900/40">(optional)</span></label>
                                    <input id="a-line2" wire:model.blur="address.line2" maxlength="160" autocomplete="address-line2" class="input">
                                </div>
                                <div>
                                    <label for="a-landmark" class="field-label">Landmark <span class="font-normal text-plum-900/40">(optional)</span></label>
                                    <input id="a-landmark" wire:model.blur="address.landmark" maxlength="120" placeholder="Near the temple" class="input">
                                </div>
                                <div>
                                    <label for="a-pin" class="field-label">Pincode</label>
                                    <input id="a-pin" wire:model.live.debounce.400ms="address.pincode" inputmode="numeric" maxlength="7" autocomplete="postal-code" placeholder="600001" class="input tracking-widest @error('address.pincode') input-error @enderror">
                                    @error('address.pincode') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="a-city" class="field-label">City</label>
                                    <input id="a-city" wire:model.blur="address.city" maxlength="80" autocomplete="address-level2" class="input @error('address.city') input-error @enderror">
                                    @error('address.city') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="a-state" class="field-label">State</label>
                                    <select id="a-state" wire:model="address.state" autocomplete="address-level1" class="input @error('address.state') input-error @enderror">
                                        <option value="">Choose a state</option>
                                        @foreach ($states as $state)
                                            <option value="{{ $state }}">{{ $state }}</option>
                                        @endforeach
                                    </select>
                                    @error('address.state') <p class="error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
                                <div class="flex gap-2" role="radiogroup" aria-label="Address type">
                                    @foreach (['home' => 'Home', 'work' => 'Work', 'other' => 'Other'] as $value => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" wire:model.live="address.type" value="{{ $value }}" class="peer sr-only">
                                            <span class="chip peer-checked:bg-plum-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-rose-400">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-plum-900/70">
                                    <input type="checkbox" wire:model="address.is_default" class="h-4 w-4 rounded border-plum-900/20 text-rose-600 focus:ring-rose-500"> Make this my default
                                </label>
                            </div>
                            @if ($addresses->isNotEmpty())
                                <button type="button" wire:click="saveAddress" class="btn-dark btn-sm mt-5" wire:loading.attr="disabled" wire:target="saveAddress">Save &amp; use this address</button>
                            @else
                                <p class="mt-4 text-xs text-plum-900/45">We'll save this address to your account when you place the order.</p>
                            @endif
                        </div>
                    @endif
                    @error('addressId') <p class="error mt-3">{{ $message }}</p> @enderror
                </section>

                {{-- ── 2. Gift note ───────────────────────────── --}}
                <section class="card overflow-hidden p-6 sm:p-8" aria-labelledby="step-note">
                    <header class="flex items-center gap-4">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gold-100 font-display text-xl font-semibold text-gold-700">2</span>
                        <div>
                            <h2 id="step-note" class="font-display text-2xl font-semibold">A note for them</h2>
                            <p class="text-sm text-plum-900/55">Written on a card, tucked into the wrap. Free.</p>
                        </div>
                    </header>

                    <div class="mt-6 grid gap-6 md:grid-cols-2">
                        <div>
                            <label for="note" class="field-label">Your message <span class="font-normal text-plum-900/40">(optional)</span></label>
                            <textarea id="note" x-model="note" maxlength="300" rows="5" placeholder="Happy birthday, Amma! Thank you for every little thing. ♥" class="input resize-none @error('giftMessage') input-error @enderror"></textarea>
                            <div class="mt-1 flex justify-between text-xs text-plum-900/45">
                                <span>Emojis welcome ✨</span>
                                <span class="tabular-nums" :class="note.length > 270 && 'font-semibold text-rose-600'"><span x-text="note.length"></span>/300</span>
                            </div>
                            @error('giftMessage') <p class="error">{{ $message }}</p> @enderror
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach (['Happy birthday! 🎂', 'Happy anniversary ♥', 'Thinking of you 🌸', 'Congratulations! 🎉', 'Love you always'] as $idea)
                                    <button type="button" @click="note = @js($idea)" class="rounded-full bg-cream-100 px-3 py-1 text-xs font-medium text-plum-900/70 hover:bg-rose-50 hover:text-rose-700">{{ $idea }}</button>
                                @endforeach
                            </div>
                            <label for="from" class="field-label mt-4">Signed as</label>
                            <input id="from" x-model="from" maxlength="60" placeholder="Your name" class="input">
                        </div>

                        {{-- Live card preview --}}
                        <div class="relative grid place-items-center py-4" aria-hidden="true">
                            <div class="absolute inset-6 rotate-3 rounded-3xl bg-rose-200/60"></div>
                            <div class="paper relative w-full max-w-xs -rotate-2 rounded-3xl bg-cream-50 p-6 shadow-lift ring-1 ring-plum-900/5 transition duration-500 hover:rotate-0">
                                <div class="absolute -top-4 left-1/2 grid h-10 w-10 -translate-x-1/2 place-items-center rounded-full bg-rose-700 text-white shadow-lg ring-4 ring-cream-50"><x-heroicon-s-heart class="h-5 w-5" /></div>
                                <p class="mt-3 text-center text-[0.65rem] font-bold uppercase tracking-[0.3em] text-plum-900/35">A note for you</p>
                                <p class="mt-4 min-h-[6rem] whitespace-pre-line break-words text-center font-script text-2xl leading-snug text-plum-900"
                                   x-text="note.trim() || 'Your words will appear here…'" :class="!note.trim() && 'text-plum-900/30'"></p>
                                <p class="mt-4 text-right font-script text-xl text-rose-700" x-show="from.trim()" x-text="'— ' + from"></p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ── 3. Payment ─────────────────────────────── --}}
                <section class="card p-6 sm:p-8" aria-labelledby="step-pay">
                    <header class="flex items-center gap-4">
                        <span class="grid h-11 w-11 place-items-center rounded-2xl bg-plum-900 font-display text-xl font-semibold text-white">3</span>
                        <div>
                            <h2 id="step-pay" class="font-display text-2xl font-semibold">How would you like to pay?</h2>
                            <p class="text-sm text-plum-900/55">Payments are encrypted and handled by Razorpay.</p>
                        </div>
                    </header>

                    <div class="mt-6 space-y-3" role="radiogroup" aria-label="Payment method">
                        <label class="group relative flex cursor-pointer items-center gap-4 rounded-3xl p-5 transition {{ $paymentMethod === 'razorpay' ? 'bg-rose-50/70 ring-2 ring-rose-500' : 'bg-cream-50 ring-1 ring-plum-900/10 hover:ring-rose-300' }}">
                            <input type="radio" wire:model.live="paymentMethod" value="razorpay" class="sr-only">
                            <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-gradient-to-br from-rose-500 to-plum-700 text-white shadow-glow"><x-heroicon-s-bolt class="h-6 w-6" /></span>
                            <span class="flex-1">
                                <span class="block font-semibold">Pay online <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[0.65rem] font-bold uppercase tracking-wider text-emerald-700">Fastest</span></span>
                                <span class="mt-1 flex flex-wrap gap-1.5">
                                    @foreach (['UPI', 'GPay', 'PhonePe', 'Cards', 'Net banking', 'Wallets'] as $way)
                                        <span class="rounded-md bg-white px-1.5 py-0.5 text-[0.7rem] font-semibold text-plum-900/60 ring-1 ring-plum-900/10">{{ $way }}</span>
                                    @endforeach
                                </span>
                            </span>
                            <span class="grid h-6 w-6 flex-none place-items-center rounded-full ring-2 transition {{ $paymentMethod === 'razorpay' ? 'bg-rose-600 ring-rose-600' : 'ring-plum-900/20' }}"><span class="h-2 w-2 rounded-full bg-white"></span></span>
                        </label>

                        @if ($allowsCod)
                            <label class="group relative flex cursor-pointer items-center gap-4 rounded-3xl p-5 transition {{ $paymentMethod === 'cod' ? 'bg-rose-50/70 ring-2 ring-rose-500' : 'bg-cream-50 ring-1 ring-plum-900/10 hover:ring-rose-300' }}">
                                <input type="radio" wire:model.live="paymentMethod" value="cod" class="sr-only">
                                <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-gold-100 text-gold-700"><x-heroicon-s-banknotes class="h-6 w-6" /></span>
                                <span class="flex-1">
                                    <span class="block font-semibold">Cash on delivery</span>
                                    <span class="block text-sm text-plum-900/55">Pay when it arrives{{ $codFee > 0 ? ' · '.inr($codFee, false).' handling fee' : '' }}</span>
                                </span>
                                <span class="grid h-6 w-6 flex-none place-items-center rounded-full ring-2 transition {{ $paymentMethod === 'cod' ? 'bg-rose-600 ring-rose-600' : 'ring-plum-900/20' }}"><span class="h-2 w-2 rounded-full bg-white"></span></span>
                            </label>
                        @else
                            <div class="flex items-center gap-4 rounded-3xl bg-cream-50/60 p-5 opacity-70 border-2 border-dashed border-plum-900/10">
                                <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-plum-900/5 text-plum-900/35"><x-heroicon-o-banknotes class="h-6 w-6" /></span>
                                <span>
                                    <span class="block font-semibold text-plum-900/60">Cash on delivery</span>
                                    <span class="block text-sm text-plum-900/45">{{ $hasPersonalized ? 'Not available for personalised gifts — they\'re made just for you.' : 'Not available for these gifts.' }}</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    @if ($allowsOpenBox)
                        <label class="mt-5 flex cursor-pointer items-start gap-4 rounded-3xl bg-gradient-to-r from-gold-100/80 to-cream-50 p-5 ring-1 ring-gold-500/20">
                            <span class="relative mt-0.5 inline-flex flex-none">
                                <input type="checkbox" wire:model.live="openBox" class="peer sr-only">
                                <span class="h-6 w-11 rounded-full bg-plum-900/15 transition peer-checked:bg-emerald-500"></span>
                                <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                            </span>
                            <span>
                                <span class="block font-semibold">Open-box delivery {{ $openBoxFee > 0 ? '· '.inr($openBoxFee, false) : '· Free' }}</span>
                                <span class="block text-sm text-plum-900/60">Our rider opens the parcel at the door so you can check the gift before accepting it.</span>
                            </span>
                        </label>
                    @endif
                </section>
            </div>

            {{-- ── Summary ───────────────────────────────────────── --}}
            <aside class="lg:col-span-5">
                <div class="card sticky top-36 overflow-hidden">
                    <div class="bg-plum-900 px-6 py-5 text-cream-50">
                        <div class="flex items-center justify-between">
                            <p class="font-display text-xl font-semibold">Your order</p>
                            <a href="{{ route('cart') }}" class="text-xs font-semibold text-cream-50/70 hover:text-white">Edit cart</a>
                        </div>
                        @if ($deliverBy)
                            <p class="mt-2 flex items-center gap-2 text-sm text-cream-50/80"><x-heroicon-o-truck class="h-5 w-5 text-gold-300" /> Arrives by <span class="font-semibold text-gold-300">{{ $deliverBy->format('D, j M') }}</span></p>
                        @endif
                    </div>

                    <div class="p-6">
                        <ul class="max-h-72 space-y-4 overflow-y-auto pr-1 [scrollbar-width:thin]" role="list">
                            @foreach ($totals->lines as $line)
                                @php
                                    $item = $line['item'];
                                    $image = $item->product->images->sortByDesc('is_primary')->first();
                                    $chips = $item->personalizations->filter(fn ($p) => $p->field?->type !== FieldType::Photo && filled($p->value_text));
                                    $photos = $item->personalizations->filter(fn ($p) => $p->field?->type === FieldType::Photo)->sum(fn ($p) => count($p->file_paths ?? []));
                                @endphp
                                <li wire:key="sum-{{ $item->id }}" class="flex gap-3">
                                    <span class="relative h-16 w-14 flex-none">
                                        <img src="{{ $image ? $image->sizeUrl(300) : asset('images/placeholder-gift.svg') }}" alt="" class="h-full w-full rounded-xl object-cover" @if ($loop->index >= 3) loading="lazy" decoding="async" @endif>
                                        <span class="absolute -right-2 -top-2 grid h-6 min-w-6 place-items-center rounded-full bg-plum-900 px-1.5 text-[0.7rem] font-bold text-white ring-2 ring-white">{{ $line['qty'] }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold">{{ $item->product->name }}</span>
                                        @if ($item->variant) <span class="block text-xs text-plum-900/50">{{ $item->variant->label }}</span> @endif
                                        @if ($chips->isNotEmpty() || $photos)
                                            <span class="mt-1 block truncate text-xs text-rose-700">
                                                {{ $chips->map(fn ($p) => '“'.$p->value_text.'”')->implode(' · ') }}{{ $photos ? ($chips->isNotEmpty() ? ' · ' : '').$photos.' '.str('photo')->plural($photos) : '' }}
                                            </span>
                                        @endif
                                    </span>
                                    <span class="text-sm font-semibold">{{ inr($line['gross'] - $line['auto']) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Coupon --}}
                        <div class="mt-6 border-t border-plum-900/5 pt-5">
                            @if ($totals->coupon)
                                <div class="flex items-center justify-between gap-3 rounded-2xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-100">
                                    <span class="flex items-center gap-2 text-sm"><x-heroicon-s-ticket class="h-5 w-5 text-emerald-600" />
                                        <span><span class="font-bold tracking-wide text-emerald-700">{{ $totals->coupon->code }}</span><span class="block text-xs text-emerald-700/70">{{ $totals->coupon->summary }}</span></span>
                                    </span>
                                    <button type="button" wire:click="removeCoupon" class="text-xs font-semibold text-plum-900/50 hover:text-rose-600">Remove</button>
                                </div>
                            @else
                                <form wire:submit="applyCoupon" class="flex gap-2">
                                    <label for="coupon" class="sr-only">Coupon code</label>
                                    <input id="coupon" wire:model="code" maxlength="40" autocomplete="off" placeholder="Coupon code" class="input flex-1 uppercase tracking-wider placeholder:normal-case placeholder:tracking-normal">
                                    <button class="btn-dark btn-sm" wire:loading.attr="disabled" wire:target="applyCoupon">Apply</button>
                                </form>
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
                            @if ($totals->codFee > 0)
                                <div class="flex justify-between"><dt class="text-plum-900/65">Cash handling</dt><dd class="font-semibold">{{ inr($totals->codFee) }}</dd></div>
                            @endif
                            @if ($totals->openBoxFee > 0)
                                <div class="flex justify-between"><dt class="text-plum-900/65">Open-box delivery</dt><dd class="font-semibold">{{ inr($totals->openBoxFee) }}</dd></div>
                            @endif
                            @unless ($totals->taxInclusive)
                                <div class="flex justify-between"><dt class="text-plum-900/65">GST</dt><dd class="font-semibold">{{ inr($totals->tax) }}</dd></div>
                            @endunless
                            <div class="flex justify-between text-plum-900/50"><dt>Gift wrap &amp; note card</dt><dd class="font-semibold text-emerald-600">Free</dd></div>
                        </dl>

                        <div class="mt-5 flex items-end justify-between border-t border-dashed border-plum-900/15 pt-5">
                            <div>
                                <p class="text-sm font-semibold">To pay</p>
                                <p class="text-xs text-plum-900/50">{{ $totals->taxInclusive ? 'Incl. GST of '.inr($totals->tax) : 'Incl. GST' }}</p>
                            </div>
                            <p class="font-display text-3xl font-semibold" wire:loading.class="opacity-40" wire:target="paymentMethod, openBox, chooseAddress, applyCoupon, removeCoupon">{{ inr($totals->grandTotal) }}</p>
                        </div>
                        @if ($totals->savings() > 0)
                            <p class="mt-3 rounded-full bg-gold-100 px-4 py-2 text-center text-xs font-bold text-gold-700">You're saving {{ inr($totals->savings(), false) }} ✨</p>
                        @endif

                        <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder"
                                class="btn-primary btn-lg group relative mt-6 hidden w-full overflow-hidden lg:inline-flex">
                            <span wire:loading.remove wire:target="placeOrder" class="inline-flex items-center gap-2">
                                <x-heroicon-m-lock-closed class="h-5 w-5" />
                                {{ $paymentMethod === 'cod' ? 'Place order' : 'Pay '.inr($totals->grandTotal, false) }}
                            </span>
                            <span wire:loading wire:target="placeOrder" class="inline-flex items-center gap-2">Wrapping it up…</span>
                            <span class="pointer-events-none absolute inset-y-0 -left-1/3 w-1/3 -skew-x-12 bg-white/25 transition-all duration-700 group-hover:left-full"></span>
                        </button>
                        <p class="mt-4 hidden items-center justify-center gap-1.5 text-xs text-plum-900/50 lg:flex"><x-heroicon-m-shield-check class="h-4 w-4 text-emerald-500" /> 100% secure · Easy help on WhatsApp</p>
                    </div>
                </div>
            </aside>
        </div>

        {{-- Mobile: total + button always in reach --}}
        <div class="fixed inset-x-0 bottom-0 z-40 border-t border-plum-900/10 bg-white/90 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur-xl lg:hidden">
            <div class="flex items-center gap-4">
                <div>
                    <p class="text-xs text-plum-900/55">To pay</p>
                    <p class="font-display text-2xl font-semibold leading-none">{{ inr($totals->grandTotal) }}</p>
                </div>
                <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" class="btn-primary flex-1">
                    <span wire:loading.remove wire:target="placeOrder" class="inline-flex items-center gap-2"><x-heroicon-m-lock-closed class="h-5 w-5" /> {{ $paymentMethod === 'cod' ? 'Place order' : 'Pay now' }}</span>
                    <span wire:loading wire:target="placeOrder">Wrapping it up…</span>
                </button>
            </div>
        </div>
        <div class="h-20 lg:hidden"></div>
    @endif
</div>
