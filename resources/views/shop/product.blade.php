@extends('layouts.shop')

@php
    $images = $product->images->sortByDesc('is_primary')->values();
    $offer = app(\App\Services\PriceCalculator::class)->offer($product);
    $category = $product->primaryCategory;
    $trail = collect();
    for ($c = $category; $c; $c = $c->parent) { $trail->prepend($c); }
    $personalised = $product->personalizationFields->isNotEmpty();
@endphp

@section('title', $product->seo_title ?: $product->name)
@section('description', $product->seo_description ?: $product->short_description)
@section('og_type', 'product')
@section('og_image', $images->first()?->sizeUrl(1600) ?? '')

@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'sku' => $product->sku,
        'description' => strip_tags($product->short_description ?: $product->description),
        'image' => $images->map->url->all(),
        'brand' => ['@type' => 'Brand', 'name' => \App\Models\Setting::get('store_name')],
        'aggregateRating' => $product->review_count ? ['@type' => 'AggregateRating', 'ratingValue' => (float) $product->avg_rating, 'reviewCount' => $product->review_count] : null,
        'offers' => [
            '@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => $offer->final, 'url' => route('product', $product),
            'availability' => ($product->is_made_to_order || ! $product->track_stock || $product->stock_qty > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <div class="shell pt-6 sm:pt-8">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-1.5 text-xs font-medium text-plum-900/50">
            <a href="{{ route('home') }}" class="hover:text-rose-600">Home</a>
            @foreach ($trail as $crumb)
                <x-heroicon-m-chevron-right class="h-3 w-3" />
                <a href="{{ route('category', $crumb) }}" class="hover:text-rose-600">{{ $crumb->name }}</a>
            @endforeach
            <x-heroicon-m-chevron-right class="h-3 w-3" />
            <span class="text-plum-900/80">{{ \Illuminate\Support\Str::limit($product->name, 40) }}</span>
        </nav>

        <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
            {{-- ── Gallery ────────────────────────────────────── --}}
            <div class="lg:col-span-7">
                <div class="lg:sticky lg:top-36" x-data="gallery({{ max(1, $images->count()) }})">
                    <div class="flex flex-col-reverse gap-4 sm:flex-row">
                        @if ($images->count() > 1)
                            <div class="scrollbar-none flex gap-3 overflow-x-auto sm:max-h-[36rem] sm:flex-col sm:overflow-y-auto">
                                @foreach ($images as $i => $image)
                                    <button type="button" @click="go({{ $i }})" aria-label="Show photo {{ $i + 1 }}"
                                            :class="active === {{ $i }} ? 'ring-2 ring-rose-500 ring-offset-2 ring-offset-cream-100' : 'opacity-70 hover:opacity-100'"
                                            class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-cream-200 transition">
                                        <img src="{{ $image->sizeUrl(300) }}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="relative flex-1">
                            <div class="relative aspect-square overflow-hidden rounded-4xl bg-cream-200 shadow-card sm:aspect-[4/5]"
                                 @mouseenter="zoom = true" @mouseleave="zoom = false" @mousemove="move($event)"
                                 @touchstart.passive="touchStart($event)" @touchend="touchEnd($event)">
                                @forelse ($images as $i => $image)
                                    <img src="{{ $image->sizeUrl(1600) }}" alt="{{ $image->alt ?: $product->name }}"
                                         x-show="active === {{ $i }}" @if ($i > 0) x-cloak @endif
                                         x-transition:enter="transition duration-500" x-transition:enter-start="opacity-0 scale-[1.02]"
                                         :style="zoom ? `transform: scale(1.8); transform-origin: ${origin}` : ''"
                                         class="absolute inset-0 h-full w-full cursor-zoom-in object-cover transition-transform duration-200"
                                         @if ($i === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                                @empty
                                    <img src="{{ asset('images/placeholder-gift.svg') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                                @endforelse

                                <div class="pointer-events-none absolute left-4 top-4 flex flex-col gap-2">
                                    @if ($offer->percentOff())
                                        <span class="badge-sale px-3 py-1.5 text-xs">{{ $offer->percentOff() }}% off</span>
                                    @endif
                                    @if ($personalised)
                                        <span class="badge-soft px-3 py-1.5 text-xs normal-case tracking-normal"><x-heroicon-m-sparkles class="h-3.5 w-3.5 text-rose-500" /> Made just for them</span>
                                    @endif
                                </div>
                            </div>

                            @if ($images->count() > 1)
                                <div class="pointer-events-none absolute inset-x-0 bottom-4 flex justify-center gap-1.5 sm:hidden">
                                    @foreach ($images as $i => $image)
                                        <span class="h-1.5 rounded-full bg-white/90 transition-all" :class="active === {{ $i }} ? 'w-6' : 'w-1.5 opacity-60'"></span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Details & buy box ──────────────────────────── --}}
            <div class="lg:col-span-5">
                @if ($category)
                    <a href="{{ route('category', $category) }}" class="eyebrow hover:text-rose-700">{{ $category->name }}</a>
                @endif
                <h1 class="mt-2 font-display text-3xl font-semibold leading-[1.1] text-balance sm:text-[2.6rem]">{{ $product->name }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                    @if ($product->review_count > 0)
                        <a href="#reviews" class="flex items-center gap-2 hover:text-rose-600">
                            <x-shop.stars :rating="$product->avg_rating" />
                            <span class="font-semibold">{{ number_format((float) $product->avg_rating, 1) }}</span>
                            <span class="text-plum-900/50">· {{ $product->review_count }} {{ \Illuminate\Support\Str::plural('review', $product->review_count) }}</span>
                        </a>
                    @endif
                    @if ($product->sku)
                        <span class="text-xs text-plum-900/40">SKU {{ $product->sku }}</span>
                    @endif
                </div>

                @if ($product->short_description)
                    <p class="lead mt-4">{{ $product->short_description }}</p>
                @endif

                <div class="mt-7">
                    <livewire:product-buy-box :product="$product" />
                </div>

                {{-- Promises --}}
                <ul class="mt-8 grid grid-cols-3 gap-2 text-center text-[0.72rem] font-semibold leading-tight text-plum-900/75">
                    <li class="rounded-3xl bg-white/70 px-2 py-4 ring-1 ring-plum-900/5"><x-heroicon-o-hand-raised class="mx-auto mb-2 h-6 w-6 text-rose-500" />Handmade by artisans</li>
                    <li class="rounded-3xl bg-white/70 px-2 py-4 ring-1 ring-plum-900/5"><x-heroicon-o-shield-check class="mx-auto mb-2 h-6 w-6 text-rose-500" />Safe payments by Razorpay</li>
                    <li class="rounded-3xl bg-white/70 px-2 py-4 ring-1 ring-plum-900/5"><x-heroicon-o-map class="mx-auto mb-2 h-6 w-6 text-rose-500" />Track every step</li>
                </ul>
            </div>
        </div>

        {{-- ── How it's made (for personalised gifts) ─────────── --}}
        @if ($personalised)
            <section class="mt-20 overflow-hidden rounded-4xl bg-plum-950 px-6 py-12 text-white sm:px-12">
                <div class="grid gap-10 lg:grid-cols-4 lg:items-center">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">How it works</p>
                        <h2 class="mt-2 font-display text-3xl font-semibold">From your words<br><em class="text-rose-300">to their hands.</em></h2>
                    </div>
                    @foreach ([
                        ['heroicon-o-pencil-square', 'You personalise', 'Add names, a message or your favourite photos right here.'],
                        ['heroicon-o-paint-brush', 'We make it by hand', 'Our artisans craft it with care, usually in '.($product->production_days ?: 3).' days.'],
                        ['heroicon-o-gift', 'It arrives, gift-ready', 'Wrapped with love and tracked to the door.'],
                    ] as $n => [$icon, $title, $text])
                        <div class="relative rounded-3xl bg-white/5 p-6 ring-1 ring-white/10">
                            <span class="absolute right-5 top-4 font-display text-5xl font-semibold text-white/10">{{ $n + 1 }}</span>
                            <x-dynamic-component :component="$icon" class="h-8 w-8 text-rose-300" />
                            <p class="mt-4 font-semibold">{{ $title }}</p>
                            <p class="mt-1 text-sm text-white/60">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- ── Story / delivery tabs ──────────────────────────── --}}
        <section class="mt-16 grid gap-10 lg:grid-cols-12" x-data="{ tab: 'story' }">
            <div class="lg:col-span-8">
                <div class="mb-6 flex gap-2 overflow-x-auto scrollbar-none" role="tablist">
                    @foreach (['story' => 'The story', 'delivery' => 'Delivery & returns', 'care' => 'Care'] as $key => $label)
                        <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                                :class="tab === '{{ $key }}' ? 'chip chip-active' : 'chip'">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="card p-6 sm:p-8">
                    <div x-show="tab === 'story'" class="prose-gift">
                        {!! $product->description ? str($product->description)->sanitizeHtml() : '<p>'.e($product->short_description).'</p>' !!}
                    </div>
                    <div x-show="tab === 'delivery'" x-cloak class="prose-gift">
                        <ul>
                            <li>{{ $product->is_made_to_order ? 'Handmade to order: ready in '.($product->production_days ?: 3).' working days, then shipped.' : 'In stock: packed within a day.' }}</li>
                            <li>Delivery in about {{ \App\Models\Setting::get('delivery_days', 2) }} working days after dispatch, across India. Enter your pincode above for a date.</li>
                            <li>Track every step from your account or the <a href="{{ route('track') }}">tracking page</a>.</li>
                            <li>{{ $personalised ? 'Personalised gifts are made just for you, so we can replace them only if they arrive damaged or wrong.' : 'Something not right? Tell us within 48 hours of delivery.' }}</li>
                        </ul>
                    </div>
                    <div x-show="tab === 'care'" x-cloak class="prose-gift">
                        <p>Keep it away from direct sunlight and moisture. Wipe gently with a soft, dry cloth. Treat it like the memory it holds. ♥</p>
                    </div>
                </div>
            </div>
            <aside class="lg:col-span-4">
                <div class="relative overflow-hidden rounded-4xl bg-gradient-to-br from-rose-100 via-cream-50 to-gold-100 p-8">
                    <span class="font-script text-3xl text-rose-600">Need help choosing?</span>
                    <p class="mt-3 text-sm leading-relaxed text-plum-900/70">Tell us who it's for and the occasion; we'll suggest the perfect gift and help with the wording.</p>
                    <a href="{{ route('contact') }}" class="btn-dark btn-sm mt-5">Talk to us</a>
                    <x-heroicon-s-heart class="pointer-events-none absolute -bottom-6 -right-4 h-32 w-32 rotate-12 text-rose-200/70" />
                </div>
            </aside>
        </section>

        {{-- ── Reviews ─────────────────────────────────────────── --}}
        <section id="reviews" class="mt-20 scroll-mt-32">
            <x-shop.heading eyebrow="Loved by gifters" title="What customers <em>are saying</em>" />
            @if ($reviews->isEmpty())
                <div class="card flex flex-col items-center px-6 py-14 text-center">
                    <x-heroicon-o-chat-bubble-left-ellipsis class="h-10 w-10 text-rose-300" />
                    <p class="mt-3 font-display text-xl font-semibold">No reviews yet</p>
                    <p class="mt-1 text-sm text-plum-900/60">Be the first to gift it, and tell us how it made them smile.</p>
                </div>
            @else
                <div class="grid gap-8 lg:grid-cols-12">
                    <div class="card p-8 lg:col-span-4">
                        <p class="font-display text-6xl font-semibold">{{ number_format((float) $product->avg_rating, 1) }}</p>
                        <x-shop.stars :rating="$product->avg_rating" size="h-5 w-5" class="mt-2" />
                        <p class="mt-1 text-sm text-plum-900/55">{{ $product->review_count }} {{ \Illuminate\Support\Str::plural('review', $product->review_count) }}</p>
                        <div class="mt-6 space-y-2">
                            @foreach ($ratingBars as $star => $count)
                                @php $pct = $reviews->count() ? round($count / $reviews->count() * 100) : 0; @endphp
                                <div class="flex items-center gap-3 text-sm">
                                    <span class="w-6 font-semibold">{{ $star }}★</span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-cream-200"><span class="block h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-500" style="width: {{ $pct }}%"></span></span>
                                    <span class="w-8 text-right text-plum-900/50 tabular-nums">{{ $count }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
                        @foreach ($reviews->take(6) as $review)
                            <figure class="card flex flex-col p-6">
                                <x-shop.stars :rating="$review->rating" />
                                @if ($review->title)<p class="mt-3 font-semibold">{{ $review->title }}</p>@endif
                                <blockquote class="mt-2 flex-1 text-sm leading-relaxed text-plum-900/75">“{{ $review->body }}”</blockquote>
                                <figcaption class="mt-4 flex items-center gap-3 text-sm">
                                    <span class="grid h-9 w-9 place-items-center rounded-full bg-gradient-to-br from-rose-300 to-plum-500 text-xs font-bold text-white">{{ \Illuminate\Support\Str::of($review->user?->name ?? 'A')->substr(0, 1) }}</span>
                                    <span><span class="font-semibold">{{ $review->user?->name ?? 'A happy customer' }}</span><span class="block text-xs text-plum-900/45">Verified buyer · {{ $review->created_at->format('M Y') }}</span></span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- ── Related ─────────────────────────────────────────── --}}
        @if ($related->isNotEmpty())
            <section class="mt-20">
                <x-shop.heading eyebrow="You may also love" title="More gifts <em>they'll treasure</em>" :link="$category ? route('category', $category) : null" />
                <x-shop.rail :products="$related" />
            </section>
        @endif
    </div>
@endsection
