@php
    use App\Enums\FieldType;
    use App\Enums\OrderStatus;
    $first = str($order->shipping_address['name'] ?? $order->user?->name ?? 'friend')->before(' ');
    $buyer = str(auth('web')->user()?->name ?? '')->before(' ');
    $cancelled = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::PaymentFailed, OrderStatus::Refunded], true);
    $needsPhotos = $order->items->flatMap->personalizations->contains(fn ($p) => $p->type === FieldType::Photo && $p->is_required && count($p->file_paths ?? []) < max(1, (int) $p->min_files));
    $note = $order->customer_note;
    $trackUrl = route('track', ['order' => $order->order_number, 'phone' => $order->shipping_address['phone'] ?? '']);
@endphp

@extends('layouts.shop')

@section('title', 'Thank you!')

@push('head')
    <style>
        @keyframes gol-confetti { 0% { transform: translate3d(0, -10vh, 0) rotate(0); opacity: 1 } 100% { transform: translate3d(var(--dx), 105vh, 0) rotate(var(--r)); opacity: .9 } }
        @keyframes gol-pop-in { 0% { transform: scale(.4); opacity: 0 } 60% { transform: scale(1.08); opacity: 1 } 100% { transform: scale(1) } }
        @keyframes gol-ring { 0% { transform: scale(.8); opacity: .7 } 100% { transform: scale(1.9); opacity: 0 } }
        @keyframes gol-check { to { stroke-dashoffset: 0 } }
        .gol-confetti-piece { position: fixed; top: 0; z-index: 90; pointer-events: none; animation: gol-confetti var(--t) cubic-bezier(.2,.6,.4,1) var(--d) forwards }
        @media (prefers-reduced-motion: reduce) { .gol-confetti-piece { display: none } }
    </style>
@endpush

@section('content')
    <div class="shell py-10 sm:py-16"
         x-data="{ copied: false }"
         x-init="if (!{{ $cancelled ? 'true' : 'false' }}) {
            const colors = ['#be185d', '#f472b6', '#c8963e', '#f3d9a4', '#7c2d5b', '#ffffff'];
            for (let i = 0; i < 90; i++) {
                const p = document.createElement('span');
                const size = 6 + Math.random() * 8;
                p.className = 'gol-confetti-piece';
                p.style.left = (Math.random() * 100) + 'vw';
                p.style.width = size + 'px';
                p.style.height = (size * (Math.random() > .5 ? .45 : 1)) + 'px';
                p.style.background = colors[i % colors.length];
                p.style.borderRadius = Math.random() > .6 ? '50%' : '2px';
                p.style.setProperty('--dx', (Math.random() * 30 - 15) + 'vw');
                p.style.setProperty('--r', (Math.random() * 900 - 450) + 'deg');
                p.style.setProperty('--t', (2.6 + Math.random() * 2.2) + 's');
                p.style.setProperty('--d', (Math.random() * .7) + 's');
                document.body.appendChild(p);
                setTimeout(() => p.remove(), 6000);
            }
         }">

        {{-- ── Hero ─────────────────────────────────────────────── --}}
        <section class="relative isolate overflow-hidden rounded-[2.75rem] bg-plum-900 px-6 py-14 text-center text-cream-50 sm:px-12 sm:py-20">
            <div class="absolute -left-24 -top-24 -z-10 h-80 w-80 rounded-full bg-rose-500/40 blur-3xl"></div>
            <div class="absolute -bottom-32 right-0 -z-10 h-96 w-96 rounded-full bg-gold-500/25 blur-3xl"></div>
            <svg class="absolute inset-0 -z-10 h-full w-full opacity-[0.06]" aria-hidden="true">
                <defs><pattern id="ty-dots" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="currentColor" /></pattern></defs>
                <rect width="100%" height="100%" fill="url(#ty-dots)" />
            </svg>

            @if ($cancelled)
                <div class="mx-auto grid h-24 w-24 place-items-center rounded-full bg-white/10 text-5xl">🕊️</div>
                <h1 class="mt-6 font-display text-4xl font-semibold sm:text-5xl">This order is {{ strtolower($order->status->getLabel()) }}</h1>
                <p class="mx-auto mt-4 max-w-lg text-cream-50/75">Order {{ $order->order_number }}. If you paid, any refund goes back to the same account.</p>
            @else
                <div class="relative mx-auto h-28 w-28">
                    <span class="absolute inset-0 rounded-full bg-gold-500/40 motion-safe:animate-[gol-ring_1.8s_ease-out_infinite]"></span>
                    <span class="absolute inset-0 rounded-full bg-rose-500/30 motion-safe:animate-[gol-ring_1.8s_ease-out_.6s_infinite]"></span>
                    <span class="relative grid h-28 w-28 place-items-center rounded-full bg-gradient-to-br from-gold-300 to-gold-500 shadow-glow motion-safe:animate-[gol-pop-in_.7s_cubic-bezier(.2,.9,.3,1.3)_both]">
                        <svg viewBox="0 0 52 52" class="h-14 w-14 text-plum-950" aria-hidden="true"><path d="M14 27 l8 8 l16 -18" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="48" stroke-dashoffset="48" class="motion-safe:animate-[gol-check_.5s_ease-out_.5s_forwards] motion-reduce:[stroke-dashoffset:0]" /></svg>
                    </span>
                </div>
                <p class="mt-8 font-script text-3xl text-gold-300">Thank you{{ $buyer->isNotEmpty() ? ', '.$buyer : '' }}!</p>
                <h1 class="mx-auto mt-2 max-w-2xl font-display text-4xl font-semibold leading-[1.1] sm:text-6xl">Your gift is in <em class="text-rose-300">good hands</em></h1>
                <p class="mx-auto mt-5 max-w-lg text-cream-50/75">
                    {{ $order->payment_method === 'cod' ? 'Order placed — pay when it arrives.' : 'Payment received.' }}
                    We've emailed the details. Now we get to the fun part: making it.
                </p>
            @endif

            <div class="mt-8 inline-flex items-center gap-2 rounded-full bg-white/10 py-1.5 pl-5 pr-1.5 text-sm ring-1 ring-white/15">
                <span class="text-cream-50/70">Order</span>
                <span class="font-mono font-bold tracking-wide text-white">{{ $order->order_number }}</span>
                <button type="button" @click="navigator.clipboard?.writeText(@js($order->order_number)); copied = true; setTimeout(() => copied = false, 1800)"
                        class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold hover:bg-white/25">
                    <span x-show="!copied">Copy</span><span x-show="copied" x-cloak>Copied ✓</span>
                </button>
            </div>
        </section>

        @if ($needsPhotos && ! $cancelled)
            <div class="mx-auto -mt-6 max-w-3xl px-2">
                <div class="relative flex items-center gap-4 rounded-3xl bg-gold-100 px-6 py-4 shadow-lift ring-1 ring-gold-500/30">
                    <span class="text-3xl">📸</span>
                    <p class="text-sm text-gold-700"><span class="font-bold">We still need a photo or two.</span> Reply to your order email with them, or send them on WhatsApp with your order number.</p>
                </div>
            </div>
        @endif

        <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- ── Facts ──────────────────────────────────────── --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:col-span-12">
                <div class="card flex items-center gap-4 p-5">
                    <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-rose-50 text-rose-600"><x-heroicon-o-calendar-days class="h-6 w-6" /></span>
                    <span><span class="block text-xs font-semibold uppercase tracking-wider text-plum-900/45">Arrives by</span>
                        <span class="font-display text-xl font-semibold">{{ $cancelled ? '—' : $order->deliver_by?->format('D, j M') }}</span></span>
                </div>
                <div class="card flex items-center gap-4 p-5">
                    <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-gold-100 text-gold-700"><x-heroicon-o-map-pin class="h-6 w-6" /></span>
                    <span class="min-w-0"><span class="block text-xs font-semibold uppercase tracking-wider text-plum-900/45">Going to</span>
                        <span class="block truncate font-semibold">{{ $order->shipping_address['name'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }}</span>
                        <span class="block truncate text-xs text-plum-900/50">{{ $order->shipping_address_line }}</span></span>
                </div>
                <div class="card flex items-center gap-4 p-5">
                    <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-heroicon-o-banknotes class="h-6 w-6" /></span>
                    <span><span class="block text-xs font-semibold uppercase tracking-wider text-plum-900/45">{{ $order->payment_method === 'cod' ? 'Pay on delivery' : 'Paid' }}</span>
                        <span class="font-display text-xl font-semibold">{{ inr($order->grand_total) }}</span></span>
                </div>
            </div>

            {{-- ── What happens next ────────────────────────────── --}}
            @unless ($cancelled)
                <section class="card p-6 sm:p-8 lg:col-span-7" aria-labelledby="next-heading">
                    <h2 id="next-heading" class="font-display text-2xl font-semibold">What happens next</h2>
                    <ol class="relative mt-6 space-y-6 before:absolute before:bottom-3 before:left-[1.15rem] before:top-3 before:w-0.5 before:bg-gradient-to-b before:from-emerald-400 before:via-rose-200 before:to-plum-900/10">
                        @foreach ([
                            ['check-badge', 'Order confirmed', 'Just now. We\'ve got everything we need'.($needsPhotos ? ', except a photo' : '').'.', true],
                            ['paint-brush', 'We make it by hand', 'Names engraved, photos printed, every detail checked twice.', false],
                            ['gift', 'Wrapped with your note', $note ? 'Your message goes on a card, tucked inside.' : 'Gift-wrapped with a little card, free.', false],
                            ['truck', 'On its way', 'You\'ll get a tracking link the moment it ships.', false],
                        ] as [$icon, $heading, $body, $done])
                            <li class="relative flex gap-4">
                                <span class="relative z-10 grid h-10 w-10 flex-none place-items-center rounded-full {{ $done ? 'bg-emerald-500 text-white shadow-[0_0_0_6px_rgba(16,185,129,.15)]' : 'bg-white text-plum-900/45 ring-1 ring-plum-900/10' }}">
                                    <x-dynamic-component :component="'heroicon-m-'.$icon" class="h-5 w-5" />
                                </span>
                                <span class="pt-1">
                                    <span class="block font-semibold {{ $done ? '' : 'text-plum-900/80' }}">{{ $heading }}</span>
                                    <span class="block text-sm text-plum-900/55">{{ $body }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endunless

            {{-- ── Items + note ─────────────────────────────────── --}}
            <section class="space-y-6 {{ $cancelled ? 'lg:col-span-12' : 'lg:col-span-5' }}">
                <div class="card p-6">
                    <p class="font-semibold">In the box</p>
                    <ul class="mt-4 space-y-4">
                        @foreach ($order->items as $item)
                            @php $texts = $item->personalizations->filter(fn ($p) => $p->type !== FieldType::Photo && filled($p->value_text)); @endphp
                            <li class="flex gap-3">
                                <img src="{{ $item->image_url ?? asset('images/placeholder-gift.svg') }}" alt="" loading="lazy" decoding="async" class="h-14 w-14 flex-none rounded-xl object-cover">
                                <span class="min-w-0 flex-1 text-sm">
                                    <span class="block font-semibold">{{ $item->product_name }} <span class="font-normal text-plum-900/45">× {{ $item->qty }}</span></span>
                                    @if ($texts->isNotEmpty())
                                        <span class="block truncate text-xs text-rose-700">{{ $texts->map(fn ($p) => '“'.$p->value_text.'”')->implode(' · ') }}</span>
                                    @endif
                                </span>
                                <span class="text-sm font-semibold">{{ inr($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($note)
                    <div class="paper relative rotate-1 rounded-3xl bg-cream-50 p-6 shadow-lift ring-1 ring-plum-900/5">
                        <p class="text-center text-[0.65rem] font-bold uppercase tracking-[0.3em] text-plum-900/35">Your note card</p>
                        <p class="mt-3 whitespace-pre-line text-center font-script text-2xl leading-snug text-plum-900">{{ $note }}</p>
                    </div>
                @endif
            </section>
        </div>

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ $trackUrl }}" class="btn-dark btn-lg"><x-heroicon-m-truck class="h-5 w-5" /> Track this order</a>
            <a href="{{ route('home') }}" class="btn-ghost btn-lg">Keep shopping</a>
        </div>
    </div>
@endsection
