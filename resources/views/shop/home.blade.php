@extends('layouts.shop')

@php
    $collage = $bestSellers->concat($newArrivals)
        ->map(fn ($p) => ['product' => $p, 'image' => $p->images->sortByDesc('is_primary')->first()])
        ->filter(fn ($x) => $x['image'])
        ->unique(fn ($x) => $x['product']->id)
        ->take(3)
        ->values();
    $captions = ['for Amma ♥', 'our first trip', 'best friends, always'];
    $occasions = ['Birthdays', 'Anniversaries', 'Valentine’s', 'Weddings', 'Baby showers', 'Friendship day', 'Raksha Bandhan', 'Diwali', 'Graduations', 'Just because'];
    $avg = $ratingStats && $ratingStats->total ? round((float) $ratingStats->average, 1) : null;
@endphp

@section('content')
    {{-- ═══ Hero ═══════════════════════════════════════════════════ --}}
    <section class="relative overflow-hidden">
        <div class="paper pointer-events-none absolute inset-0 opacity-60"></div>
        <div class="pointer-events-none absolute -left-32 top-10 h-[28rem] w-[28rem] rounded-full bg-rose-300/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-20 bottom-0 h-[26rem] w-[26rem] rounded-full bg-gold-300/25 blur-3xl"></div>

        <div class="shell relative grid items-center gap-12 pb-16 pt-10 sm:pt-14 lg:grid-cols-12 lg:gap-8 lg:pb-24 lg:pt-20">
            <div class="lg:col-span-6">
                <p class="inline-flex animate-rise items-center gap-2 rounded-full bg-white/80 px-4 py-2 text-xs font-semibold text-plum-900 shadow-card backdrop-blur">
                    <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500"></span></span>
                    Personalised by hand, delivered across India
                </p>
                <h1 class="mt-6 animate-rise font-display text-[2.9rem] font-semibold leading-[1.02] text-balance text-plum-950 [animation-delay:.08s] sm:text-6xl xl:text-7xl">
                    Gifts that say
                    <span class="relative whitespace-nowrap">
                        <em class="font-medium text-rose-600">“I remember.”</em>
                        <svg class="absolute -bottom-3 left-0 w-full text-gold-400" viewBox="0 0 300 18" fill="none" preserveAspectRatio="none" aria-hidden="true"><path d="M3 13c60-9 140-12 294-4" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="[stroke-dasharray:320] [stroke-dashoffset:320] animate-[draw_1.2s_.6s_ease-out_forwards]"/></svg>
                    </span>
                </h1>
                <p class="lead mt-7 max-w-xl animate-rise text-lg [animation-delay:.16s]">
                    Their name in wood, your story in an album, a photo they'll keep for years.
                    Tell us what to write. We'll make it by hand and send it, gift-wrapped.
                </p>
                <div class="mt-9 flex animate-rise flex-wrap gap-3 [animation-delay:.24s]">
                    <a href="{{ route('search') }}" class="btn-primary btn-lg">Find their gift <x-heroicon-m-arrow-right class="h-5 w-5" /></a>
                    <a href="#try-it" class="btn-ghost btn-lg"><x-heroicon-o-pencil-square class="h-5 w-5 text-rose-500" /> Try a name</a>
                </div>
                <dl class="mt-10 grid max-w-lg animate-rise grid-cols-3 gap-4 [animation-delay:.32s]">
                    <div>
                        <dt class="text-xs text-plum-900/55">Rated</dt>
                        <dd class="mt-0.5 flex items-center gap-1 font-display text-2xl font-semibold">{{ $avg ?? '5.0' }}<x-heroicon-s-star class="h-5 w-5 text-gold-500" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-plum-900/55">Made by</dt>
                        <dd class="mt-0.5 font-display text-2xl font-semibold">hand</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-plum-900/55">Ships</dt>
                        <dd class="mt-0.5 font-display text-2xl font-semibold">pan-India</dd>
                    </div>
                </dl>
            </div>

            {{-- Polaroid collage --}}
            <div class="relative mx-auto h-[26rem] w-full max-w-lg sm:h-[32rem] lg:col-span-6 lg:max-w-none">
                @foreach ($collage as $i => $item)
                    @php
                        $pos = [
                            'left-[4%] top-[8%] w-[52%] -rotate-[7deg] z-10',
                            'right-[2%] top-0 w-[48%] rotate-[6deg] z-20 [animation-delay:1.2s]',
                            'left-[24%] bottom-0 w-[50%] rotate-[2deg] z-30 [animation-delay:2.4s]',
                        ][$i];
                    @endphp
                    <a href="{{ route('product', $item['product']) }}"
                       class="group absolute {{ $pos }} animate-float rounded-[1.4rem] bg-white p-3 pb-12 shadow-[0_30px_60px_-25px_rgba(42,13,34,.45)] transition duration-500 hover:z-40 hover:rotate-0 hover:scale-105">
                        <img src="{{ $item['image']->sizeUrl(800) }}" alt="{{ $item['product']->name }}" class="aspect-square w-full rounded-2xl object-cover" @if ($i === 0) fetchpriority="high" @endif>
                        <span class="absolute inset-x-0 bottom-3 text-center font-script text-2xl text-plum-800">{{ $captions[$i] }}</span>
                    </a>
                @endforeach

                {{-- spinning seal --}}
                <div class="absolute -left-2 bottom-8 z-40 grid h-28 w-28 place-items-center sm:h-32 sm:w-32">
                    <svg viewBox="0 0 100 100" class="absolute inset-0 h-full w-full animate-[spin_18s_linear_infinite] text-plum-900">
                        <defs><path id="seal" d="M50,50 m-38,0 a38,38 0 1,1 76,0 a38,38 0 1,1 -76,0"/></defs>
                        <text font-size="9.6" font-weight="700" letter-spacing="2.4" fill="currentColor"><textPath href="#seal">HANDMADE WITH LOVE · IN INDIA ·</textPath></text>
                    </svg>
                    <span class="grid h-14 w-14 place-items-center rounded-full bg-gradient-to-br from-rose-500 to-rose-700 text-white shadow-glow"><x-heroicon-s-heart class="h-6 w-6" /></span>
                </div>

                {{-- floating hearts --}}
                <span class="absolute right-[12%] top-[46%] z-40 animate-float text-3xl text-rose-400 [animation-delay:.6s]">♥</span>
                <span class="absolute right-[40%] top-[2%] z-0 animate-float text-xl text-gold-400 [animation-delay:1.8s]">✦</span>
            </div>
        </div>
    </section>

    {{-- ═══ Occasions marquee ══════════════════════════════════════ --}}
    <div class="relative -rotate-1 overflow-hidden bg-plum-950 py-4 text-cream-100 shadow-xl">
        <div class="flex w-max animate-marquee gap-10 whitespace-nowrap font-display text-2xl italic sm:text-3xl">
            @foreach ([1, 2] as $_)
                @foreach ($occasions as $occasion)
                    <span class="flex items-center gap-10">{{ $occasion }} <span class="not-italic text-rose-400">♥</span></span>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- ═══ Categories as arches ═══════════════════════════════════ --}}
    <section class="section">
        <div class="shell">
            <x-shop.heading eyebrow="Shop by gift" title="Something for <em>every story</em>" :link="route('search')" linkText="All gifts" />
            <div class="scrollbar-none -mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:px-0 lg:grid-cols-5">
                @foreach ($categories as $category)
                    <a href="{{ route('category', $category) }}" class="group w-40 shrink-0 snap-start sm:w-auto">
                        <div class="relative aspect-[3/4] overflow-hidden rounded-t-full rounded-b-3xl bg-cream-200 shadow-card ring-4 ring-white transition duration-500 group-hover:-translate-y-1.5 group-hover:shadow-lift">
                            <img src="{{ $category->cover }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                            <div class="absolute inset-0 bg-gradient-to-t from-plum-950/70 via-plum-950/0 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                                <p class="font-display text-lg font-semibold leading-tight">{{ $category->name }}</p>
                                <p class="mt-0.5 flex items-center gap-1 text-xs text-white/75">{{ $category->gift_count }} {{ \Illuminate\Support\Str::plural('gift', $category->gift_count) }} <x-heroicon-m-arrow-right class="h-3 w-3 transition group-hover:translate-x-1" /></p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══ Best sellers / new ════════════════════════════════════ --}}
    <section class="section pt-4" x-data="{ tab: 'best' }">
        <div class="shell">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Most gifted this month</p>
                    <h2 class="title mt-2">Our <em>bestsellers</em></h2>
                </div>
                <div class="flex rounded-full bg-white p-1 shadow-card">
                    <button type="button" @click="tab = 'best'" :class="tab === 'best' ? 'bg-plum-900 text-white' : 'text-plum-900'" class="rounded-full px-5 py-2 text-sm font-semibold transition">Bestsellers</button>
                    <button type="button" @click="tab = 'new'" :class="tab === 'new' ? 'bg-plum-900 text-white' : 'text-plum-900'" class="rounded-full px-5 py-2 text-sm font-semibold transition">Just in</button>
                </div>
            </div>
            <div x-show="tab === 'best'" x-transition.opacity><x-shop.rail :products="$bestSellers" /></div>
            <div x-show="tab === 'new'" x-cloak x-transition.opacity><x-shop.rail :products="$newArrivals" /></div>
        </div>
    </section>

    {{-- ═══ Try a name: live keepsake playground ══════════════════ --}}
    <section id="try-it" class="section scroll-mt-28">
        <div class="shell">
            <div x-data="{ name: '', get shown() { return this.name.trim() || 'Ananya' } }"
                 class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-plum-950 via-plum-900 to-plum-800 px-6 py-14 text-white sm:px-12 lg:py-20">
                <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-rose-500/30 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-32 left-1/3 h-80 w-80 rounded-full bg-gold-500/20 blur-3xl"></div>

                <div class="relative grid grid-cols-1 items-center gap-12 lg:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Try it, it's free</p>
                        <h2 class="mt-3 font-display text-4xl font-semibold leading-tight sm:text-5xl">Type a name.<br><em class="text-rose-300">Watch it become a gift.</em></h2>
                        <p class="mt-5 max-w-md text-white/65">This is how personal it gets. Every letter is engraved, printed or stitched by hand once you order.</p>
                        <label for="try-name" class="sr-only">A name</label>
                        <div class="mt-8 flex max-w-md items-center gap-2 rounded-full bg-white/10 p-2 ring-1 ring-white/20 focus-within:ring-rose-300">
                            <x-heroicon-o-pencil class="ml-3 h-5 w-5 text-rose-300" />
                            <input id="try-name" x-model="name" maxlength="14" placeholder="Their name…" class="min-w-0 flex-1 border-0 bg-transparent text-lg text-white placeholder:text-white/40 focus:ring-0">
                            <a href="{{ route('search', ['personal' => 1]) }}" class="btn-primary btn-sm">Make it</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-5">
                        {{-- wooden keychain --}}
                        <div class="col-span-2 flex items-center justify-center sm:col-span-1">
                            <div class="relative">
                                <div class="mx-auto h-10 w-10 rounded-full border-[5px] border-gold-300 shadow-inner"></div>
                                <div class="-mt-1.5 flex h-28 w-56 items-center justify-center rounded-[1.6rem] bg-[linear-gradient(115deg,#b98552,#d9a873_35%,#c08a57_55%,#a8743f)] shadow-[inset_0_2px_0_rgba(255,255,255,.35),0_25px_40px_-18px_rgba(0,0,0,.6)]">
                                    <span class="pointer-events-none absolute inset-0 rounded-[1.6rem] bg-[repeating-linear-gradient(95deg,transparent_0_9px,rgba(80,40,10,.12)_9px_11px)]"></span>
                                    <span class="relative max-w-[85%] truncate font-script text-[2.6rem] leading-none text-[#5a2f10] [text-shadow:0_1px_0_rgba(255,220,170,.55)]" x-text="shown"></span>
                                </div>
                                <p class="mt-3 text-center text-xs text-white/50">Wooden name keychain</p>
                            </div>
                        </div>
                        {{-- rose gold bracelet --}}
                        <div class="flex flex-col items-center justify-center">
                            <div class="relative flex h-24 w-full max-w-[15rem] items-center justify-center">
                                <div class="absolute inset-x-0 top-1/2 h-1 -translate-y-1/2 rounded-full bg-gradient-to-r from-transparent via-[#e8b4a0] to-transparent"></div>
                                <div class="relative min-w-0 max-w-full rounded-full bg-[linear-gradient(135deg,#f6d1c1,#e0a58c_45%,#f8dccf_60%,#c98a70)] px-6 py-3 shadow-[0_15px_30px_-12px_rgba(0,0,0,.6)]">
                                    <span class="block truncate font-display text-xl font-semibold italic tracking-wide text-[#7a3d2a]" x-text="shown"></span>
                                </div>
                            </div>
                            <p class="mt-1 text-center text-xs text-white/50">Rose-gold name bracelet</p>
                        </div>
                        {{-- photo frame --}}
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-full max-w-[10rem] rotate-3 rounded-lg bg-white p-2.5 pb-9 shadow-[0_20px_40px_-15px_rgba(0,0,0,.6)]">
                                <div class="aspect-square rounded bg-gradient-to-br from-rose-200 via-cream-200 to-gold-200"></div>
                                <p class="mt-2 truncate text-center font-script text-xl text-plum-800" x-text="'love, ' + shown"></p>
                            </div>
                            <p class="mt-3 text-center text-xs text-white/50">Personalised photo frame</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ Featured collections ═══════════════════════════════════ --}}
    @foreach ($featured as $block)
        @php $collection = $block['collection']; @endphp
        <section class="section">
            <div class="shell grid grid-cols-1 gap-6 lg:grid-cols-12">
                <a href="{{ route('collection', $collection) }}"
                   class="group relative flex min-h-[22rem] flex-col justify-end overflow-hidden rounded-4xl bg-gradient-to-br from-rose-600 via-rose-700 to-plum-900 p-8 text-white shadow-lift lg:col-span-4">
                    @if ($collection->banner_image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($collection->banner_image) }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover opacity-40 mix-blend-overlay transition duration-700 group-hover:scale-105">
                    @endif
                    <span class="absolute right-6 top-6 font-script text-6xl text-white/25">♥</span>
                    <div class="relative">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-200">Collection</p>
                        <h2 class="mt-2 font-display text-4xl font-semibold leading-tight">{{ $collection->name }}</h2>
                        @if ($collection->description)
                            <p class="mt-3 line-clamp-3 text-sm text-white/75">{{ $collection->description }}</p>
                        @endif
                        @if ($collection->ends_at)
                            <div class="mt-5 inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-xs font-semibold backdrop-blur"
                                 x-data="{ left: '', tick() { const s = Math.max(0, Math.floor((new Date('{{ $collection->ends_at->toIso8601String() }}') - new Date()) / 1000)); const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60); this.left = d > 0 ? `${d}d ${h}h ${m}m` : `${h}h ${m}m ${s % 60}s` } }"
                                 x-init="tick(); setInterval(() => tick(), 1000)">
                                <x-heroicon-m-clock class="h-4 w-4" /> Ends in <span class="tabular-nums" x-text="left"></span>
                            </div>
                        @endif
                        <span class="btn-gold btn-sm mt-6 w-fit">Shop the collection <x-heroicon-m-arrow-right class="h-4 w-4" /></span>
                    </div>
                </a>
                <div class="lg:col-span-8">
                    <x-shop.rail :products="$block['products']" />
                </div>
            </div>
        </section>
    @endforeach

    {{-- ═══ Promo strips (admin banners) ═══════════════════════════ --}}
    @if ($heroes->isNotEmpty() || $strips->isNotEmpty())
        <section class="section pt-0">
            <div class="shell grid gap-5 md:grid-cols-2">
                @foreach ($heroes->concat($strips)->take(4) as $banner)
                    <a href="{{ safe_link($banner->link, route('search')) }}" class="group relative flex min-h-[15rem] items-end overflow-hidden rounded-4xl bg-plum-900 p-7 text-white shadow-card">
                        <picture>
                            @if ($banner->mobile_image)<source media="(max-width: 640px)" srcset="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->mobile_image) }}">@endif
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image) }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        </picture>
                        <div class="absolute inset-0 bg-gradient-to-t from-plum-950/85 via-plum-950/30 to-transparent"></div>
                        <div class="relative">
                            <p class="font-display text-2xl font-semibold leading-tight sm:text-3xl">{{ $banner->title }}</p>
                            @if ($banner->subtitle)<p class="mt-1 text-sm text-white/75">{{ $banner->subtitle }}</p>@endif
                            <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-gold-200">{{ $banner->button_text ?: 'Shop now' }} <x-heroicon-m-arrow-right class="h-4 w-4 transition group-hover:translate-x-1" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ═══ Under ₹299 ══════════════════════════════════════════════ --}}
    @if ($underBudget->isNotEmpty())
        <section class="section pt-4">
            <div class="shell">
                <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Little gifts, big smiles</p>
                        <h2 class="title mt-2">Under <span class="relative inline-block"><em>₹299</em><span class="absolute -right-8 -top-3 rotate-12 font-script text-xl text-gold-600">yay!</span></span></h2>
                    </div>
                    <a href="{{ route('search', ['max' => 299]) }}" class="btn-ghost btn-sm">See all under ₹299</a>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($underBudget->take(8) as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ Why us ═══════════════════════════════════════════════════ --}}
    <section class="section">
        <div class="shell grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['heroicon-o-hand-raised', 'Handmade, never mass-made', 'Every gift is finished by hand by our small team of artisans.'],
                ['heroicon-o-photo', 'Your photos, kept private', 'Uploads are stored privately and only used to make your gift.'],
                ['heroicon-o-map', 'Track every step', 'From “being made” to “at your door”, see where your gift is.'],
                ['heroicon-o-shield-check', 'Safe, simple payments', 'UPI, cards and net banking, secured by Razorpay.'],
            ] as [$icon, $title, $text])
                <div class="group rounded-4xl bg-white/70 p-7 ring-1 ring-plum-900/5 transition hover:bg-white hover:shadow-card">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-rose-50 text-rose-600 transition group-hover:rotate-[-6deg] group-hover:bg-rose-600 group-hover:text-white">
                        <x-dynamic-component :component="$icon" class="h-6 w-6" />
                    </span>
                    <p class="mt-5 font-display text-lg font-semibold">{{ $title }}</p>
                    <p class="mt-1.5 text-sm leading-relaxed text-plum-900/60">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ═══ Reviews wall ═══════════════════════════════════════════ --}}
    @if ($reviews->isNotEmpty())
        <section class="section">
            <div class="shell">
                <div class="mb-10 text-center">
                    <p class="eyebrow">Real words from real gifters</p>
                    <h2 class="title mt-2">Little notes of <em>love</em></h2>
                    @if ($avg)
                        <p class="mt-3 inline-flex items-center gap-2 text-sm text-plum-900/60"><x-shop.stars :rating="$avg" /> {{ $avg }} average from {{ $ratingStats->total }} {{ \Illuminate\Support\Str::plural('review', $ratingStats->total) }}</p>
                    @endif
                </div>
                <div class="columns-1 gap-5 sm:columns-2 lg:columns-3">
                    @foreach ($reviews as $i => $review)
                        <figure @class(['mb-5 break-inside-avoid rounded-4xl p-7 shadow-card', 'bg-white' => $i % 3 !== 1, 'bg-gradient-to-br from-rose-50 to-gold-100' => $i % 3 === 1])>
                            <span class="font-display text-5xl leading-none text-rose-300">“</span>
                            <blockquote class="-mt-3 text-[0.95rem] leading-relaxed text-plum-900/80">{{ $review->body }}</blockquote>
                            <figcaption class="mt-5 flex items-center justify-between gap-3 text-sm">
                                <span>
                                    <span class="block font-semibold">{{ $review->user?->name ?? 'A happy customer' }}</span>
                                    @if ($review->product)
                                        <a href="{{ route('product', $review->product) }}" class="text-xs text-plum-900/50 hover:text-rose-600">on {{ \Illuminate\Support\Str::limit($review->product->name, 32) }}</a>
                                    @endif
                                </span>
                                <x-shop.stars :rating="$review->rating" size="h-3.5 w-3.5" />
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══ FAQ ═══════════════════════════════════════════════════ --}}
    @if ($faqs->isNotEmpty())
        <section class="section">
            <div class="shell grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <p class="eyebrow">Good to know</p>
                    <h2 class="title mt-2">Questions, <em>answered</em></h2>
                    <p class="lead mt-4">Still wondering? We reply within a day, often within the hour.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('faq') }}" class="btn-ghost btn-sm">All questions</a>
                        <a href="{{ route('contact') }}" class="btn-dark btn-sm">Ask us</a>
                    </div>
                </div>
                <div class="space-y-3 lg:col-span-8" x-data="{ open: 0 }">
                    @foreach ($faqs as $i => $faq)
                        <div class="overflow-hidden rounded-3xl bg-white shadow-card">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}"
                                    class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold">
                                {{ $faq->question }}
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-rose-50 text-rose-600 transition" :class="open === {{ $i }} && 'rotate-45 bg-rose-600 text-white'"><x-heroicon-m-plus class="h-4 w-4" /></span>
                            </button>
                            <div x-show="open === {{ $i }}" x-collapse>
                                <div class="prose-gift px-6 pb-6 text-plum-900/70">{!! nl2br(e($faq->answer)) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('head')
    <style>@keyframes draw { to { stroke-dashoffset: 0; } }</style>
@endpush
