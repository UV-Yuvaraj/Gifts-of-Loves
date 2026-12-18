@php
    $pageTitle = trim($__env->yieldContent('title'));
    $metaTitle = $pageTitle ? $pageTitle.' · '.$store['name'] : $store['name'].' · '.$store['tagline'];
    $metaDescription = trim($__env->yieldContent('description')) ?: $store['tagline'].'. Personalised photo frames, name keychains, albums, hampers and more, handmade in India.';
    $metaImage = trim($__env->yieldContent('og_image')) ?: asset('images/placeholder-gift.svg');
    $user = auth('web')->user();
@endphp
<!DOCTYPE html>
<html lang="en-IN" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 160) }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $store['name'] }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDescription), 200) }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#2a0d22">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=caveat:600|fraunces:400,400i,500,500i,600,600i,700|plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-screen" x-data>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

    {{-- ── Announcement ─────────────────────────────────────────── --}}
    @if ($announcement)
        <div class="relative overflow-hidden text-white" style="background: {{ $announcement['bg'] }}">
            <div class="mask-fade-x flex whitespace-nowrap py-2 text-xs font-semibold tracking-wide">
                <div class="flex shrink-0 animate-marquee gap-16 pr-16">
                    @for ($i = 0; $i < 6; $i++)
                        @if ($announcement['link'])
                            <a href="{{ safe_link($announcement['link']) }}" class="hover:underline">✦ {{ $announcement['text'] }}</a>
                        @else
                            <span>✦ {{ $announcement['text'] }}</span>
                        @endif
                    @endfor
                </div>
            </div>
        </div>
    @endif

    {{-- ── Header ───────────────────────────────────────────────── --}}
    <header class="glass sticky top-0 z-40 border-b border-plum-900/5"
            x-data="{ menu: false, scrolled: false }"
            x-init="scrolled = window.scrollY > 8"
            x-effect="document.documentElement.classList.toggle('overflow-hidden', menu)"
            @scroll.window.passive="scrolled = window.scrollY > 8"
            :class="scrolled && 'shadow-[0_10px_30px_-20px_rgba(42,13,34,.35)]'">
        <div class="shell flex h-16 items-center gap-3 sm:h-20 sm:gap-6">
            <button type="button" class="icon-btn -ml-2 lg:hidden" @click="menu = true" aria-label="Open menu">
                <x-heroicon-o-bars-3 class="h-6 w-6" />
            </button>

            <x-shop.logo :store="$store" />

            {{-- Search with live suggestions --}}
            <form action="{{ route('search') }}" method="get" role="search"
                  class="relative ml-auto hidden max-w-xl flex-1 md:block lg:ml-6"
                  x-data="searchBox('{{ route('search.suggest') }}')" @click.outside="open = false" @keydown.escape="open = false">
                <label for="q" class="sr-only">Search gifts</label>
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-plum-900/40" />
                <input id="q" name="q" type="search" autocomplete="off" x-model="q" @input.debounce.250ms="fetch()" @focus="open = results.products.length > 0"
                       value="{{ request('q') }}"
                       placeholder="Search “name keychain”, “photo frame”…"
                       class="input rounded-full bg-cream-50 py-3 pl-12 pr-28">
                <button class="btn-primary btn-sm absolute right-1.5 top-1/2 -translate-y-1/2">Search</button>

                <div x-cloak x-show="open" x-transition.opacity.scale.origin.top
                     class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-3xl bg-white p-2 shadow-lift">
                    <template x-for="c in results.categories" :key="c.url">
                        <a :href="c.url" class="flex items-center gap-2 rounded-2xl px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                            <x-heroicon-m-squares-2x2 class="h-4 w-4" /> <span x-text="c.name"></span>
                        </a>
                    </template>
                    <template x-for="p in results.products" :key="p.url">
                        <a :href="p.url" class="flex items-center gap-3 rounded-2xl px-3 py-2 hover:bg-cream-100">
                            <img :src="p.image" alt="" class="h-12 w-12 rounded-xl object-cover">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold" x-text="p.name"></span>
                                <span class="block text-xs text-plum-900/50" x-text="p.category"></span>
                            </span>
                            <span class="text-sm font-bold" x-text="p.price"></span>
                        </a>
                    </template>
                    <p x-show="!loading && q.length > 1 && !results.products.length && !results.categories.length" class="px-4 py-6 text-center text-sm text-plum-900/60">
                        No gifts match yet. Try “frame”, “album” or a name.
                    </p>
                    <button x-show="results.products.length" class="mt-1 w-full rounded-2xl bg-cream-100 px-4 py-2.5 text-sm font-semibold text-plum-900 hover:bg-cream-200">
                        See all results →
                    </button>
                </div>
            </form>

            <nav class="ml-auto flex items-center gap-0.5 md:ml-0" aria-label="Your shop">
                <a href="{{ route('search') }}" class="icon-btn md:hidden" aria-label="Search"><x-heroicon-o-magnifying-glass class="h-6 w-6" /></a>
                <a href="{{ route('track') }}" class="icon-btn hidden sm:inline-grid" title="Track your order" aria-label="Track your order"><x-heroicon-o-truck class="h-6 w-6" /></a>
                @if (Route::has('account.wishlist'))
                    <a href="{{ route('account.wishlist') }}" class="icon-btn hidden sm:inline-grid" title="Wishlist" aria-label="Wishlist"><x-heroicon-o-heart class="h-6 w-6" /></a>
                @endif
                @if ($user)
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" @click="open = !open" class="icon-btn" :aria-expanded="open" aria-haspopup="true" aria-label="Your account">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-rose-400 to-plum-700 text-xs font-bold text-white ring-2 ring-white">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.right
                             class="absolute right-0 top-full z-50 mt-2 w-64 overflow-hidden rounded-3xl bg-white shadow-lift ring-1 ring-plum-900/5">
                            <div class="bg-gradient-to-br from-rose-50 to-cream-100 px-5 py-4">
                                <p class="text-xs text-plum-900/50">Hello,</p>
                                <p class="truncate font-display text-lg font-semibold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-plum-900/50">{{ $user->email }}</p>
                            </div>
                            <nav class="p-2 text-sm font-medium">
                                @if (Route::has('account'))
                                    <a href="{{ route('account') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 hover:bg-cream-100"><x-heroicon-o-user class="h-5 w-5 text-plum-900/45" /> My account</a>
                                @endif
                                <a href="{{ route('track') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 hover:bg-cream-100"><x-heroicon-o-truck class="h-5 w-5 text-plum-900/45" /> Track an order</a>
                                <a href="{{ route('cart') }}" class="flex items-center gap-3 rounded-2xl px-3 py-2.5 hover:bg-cream-100"><x-heroicon-o-shopping-bag class="h-5 w-5 text-plum-900/45" /> My cart</a>
                                <form method="post" action="{{ route('logout') }}" class="mt-1 border-t border-plum-900/5 pt-1">
                                    @csrf
                                    <button class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-rose-700 hover:bg-rose-50"><x-heroicon-o-arrow-right-start-on-rectangle class="h-5 w-5" /> Log out</button>
                                </form>
                            </nav>
                        </div>
                    </div>
                @elseif (Route::has('login'))
                    <a href="{{ route('login') }}" class="icon-btn" title="Log in" aria-label="Log in"><x-heroicon-o-user-circle class="h-6 w-6" /></a>
                @endif
                <livewire:cart-count />
            </nav>
        </div>

        {{-- Category bar (desktop) --}}
        <nav class="hidden border-t border-plum-900/5 lg:block" aria-label="Categories">
            <ul class="shell flex items-center gap-1 text-sm font-semibold">
                @foreach ($menu as $category)
                    <li class="group relative">
                        <a href="{{ route('category', $category) }}"
                           @class(['flex items-center gap-1 rounded-full px-3.5 py-3 transition hover:text-rose-600',
                                   'text-rose-600' => request()->route('category')?->is($category)])>
                            {{ $category->name }}
                            @if ($category->children->isNotEmpty())
                                <x-heroicon-m-chevron-down class="h-3.5 w-3.5 opacity-50 transition group-hover:rotate-180" />
                            @endif
                        </a>
                        @if ($category->children->isNotEmpty())
                            <div class="invisible absolute left-0 top-full z-50 w-72 translate-y-2 pt-1 opacity-0 transition group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                                <div class="rounded-3xl bg-white p-2 shadow-lift">
                                    <a href="{{ route('category', $category) }}" class="flex items-center justify-between rounded-2xl px-4 py-3 text-plum-950 hover:bg-rose-50">
                                        All {{ $category->name }} <x-heroicon-m-arrow-right class="h-4 w-4 text-rose-500" />
                                    </a>
                                    @foreach ($category->children as $child)
                                        <a href="{{ route('category', $child) }}" class="block rounded-2xl px-4 py-2.5 font-medium text-plum-900/80 hover:bg-cream-100 hover:text-rose-600">{{ $child->name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
                @foreach ($menuCollections->take(2) as $collection)
                    <li class="{{ $loop->first ? 'ml-auto' : '' }}">
                        <a href="{{ route('collection', $collection) }}" class="my-1.5 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-gold-100 to-rose-50 px-4 py-2 text-gold-700 ring-1 ring-gold-300/60 transition hover:ring-gold-500">
                            ✦ {{ $collection->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Mobile drawer: teleported to <body>, because the header's glass blur (backdrop-filter)
             would otherwise trap a fixed panel inside the header's height. --}}
        <template x-teleport="body">
        <div x-cloak x-show="menu" @keydown.escape.window="menu = false" class="fixed inset-0 z-[70] lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-plum-950/50 backdrop-blur-sm" @click="menu = false"></div>
            <aside x-show="menu" x-transition:enter="transition duration-300" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-200" x-transition:leave-end="-translate-x-full"
                   class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col overflow-y-auto bg-cream-50 shadow-2xl">
                <div class="flex items-center justify-between p-5">
                    <x-shop.logo :store="$store" />
                    <button class="icon-btn" @click="menu = false" aria-label="Close menu"><x-heroicon-o-x-mark class="h-6 w-6" /></button>
                </div>
                <form action="{{ route('search') }}" class="px-5">
                    <input name="q" type="search" placeholder="Search gifts…" class="input rounded-full">
                </form>
                <nav class="mt-4 flex-1 px-3" x-data="{ open: null }">
                    @foreach ($menu as $category)
                        <div class="border-b border-plum-900/5">
                            <div class="flex items-center">
                                <a href="{{ route('category', $category) }}" class="flex-1 px-3 py-3.5 font-semibold">{{ $category->name }}</a>
                                @if ($category->children->isNotEmpty())
                                    <button class="icon-btn" @click="open = open === {{ $category->id }} ? null : {{ $category->id }}" aria-label="Show {{ $category->name }}">
                                        <x-heroicon-m-chevron-down class="h-5 w-5 transition" ::class="open === {{ $category->id }} && 'rotate-180'" />
                                    </button>
                                @endif
                            </div>
                            @if ($category->children->isNotEmpty())
                                <div x-show="open === {{ $category->id }}" x-collapse class="pb-2 pl-4">
                                    @foreach ($category->children as $child)
                                        <a href="{{ route('category', $child) }}" class="block rounded-xl px-3 py-2 text-sm text-plum-900/75">{{ $child->name }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                    @foreach ($menuCollections as $collection)
                        <a href="{{ route('collection', $collection) }}" class="mt-3 flex items-center gap-2 rounded-2xl bg-gold-100 px-4 py-3 font-semibold text-gold-700">✦ {{ $collection->name }}</a>
                    @endforeach
                </nav>
                <div class="grid grid-cols-2 gap-2 p-5 text-sm font-semibold">
                    <a href="{{ route('track') }}" class="btn-ghost btn-sm">Track order</a>
                    <a href="{{ route('contact') }}" class="btn-ghost btn-sm">Contact us</a>
                    @if ($user)
                        <form method="post" action="{{ route('logout') }}" class="col-span-2">
                            @csrf
                            <button class="btn-ghost btn-sm w-full text-rose-700">Log out · {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-dark btn-sm">Log in</a>
                        <a href="{{ route('register') }}" class="btn-primary btn-sm">Sign up</a>
                    @endif
                </div>
            </aside>
        </div>
        </template>
    </header>

    {{-- ── Flash message as a toast ─────────────────────────────── --}}
    @if (session('status') && ! View::hasSection('inline_status'))
        <div x-init="$nextTick(() => $dispatch('toast', { title: @js(session('status')) }))"></div>
    @endif

    <main id="main" class="min-h-[60vh]">
        @yield('content')
    </main>

    {{-- ── Footer ───────────────────────────────────────────────── --}}
    <footer class="relative mt-20 overflow-hidden bg-plum-950 text-cream-100">
        <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-rose-600/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-20 h-96 w-96 rounded-full bg-gold-500/10 blur-3xl"></div>

        <div class="shell relative grid gap-12 py-16 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="font-display text-3xl font-medium leading-tight sm:text-4xl">Every gift here is<br><em class="text-rose-300">a little story of love.</em></p>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-cream-100/60">Join the list for new drops, festival offers and a birthday surprise. No spam, only love letters.</p>
                <form action="{{ route('newsletter') }}" method="post" class="mt-6 flex max-w-md gap-2 rounded-full bg-white/10 p-1.5 ring-1 ring-white/15 focus-within:ring-rose-300">
                    @csrf
                    <label for="nl-email" class="sr-only">Email</label>
                    <input id="nl-email" type="email" name="email" required placeholder="your@email.com" class="min-w-0 flex-1 border-0 bg-transparent px-4 text-sm text-white placeholder:text-white/40 focus:ring-0">
                    <button class="btn-primary btn-sm">Join</button>
                </form>
                @error('email', 'default')
                    <p class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Shop</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-cream-100/70">
                        @foreach ($menu->take(7) as $category)
                            <li><a href="{{ route('category', $category) }}" class="hover:text-white">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Help</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-cream-100/70">
                        <li><a href="{{ route('track') }}" class="hover:text-white">Track your order</a></li>
                        <li><a href="{{ route('faq') }}" class="hover:text-white">FAQ</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-white">Contact us</a></li>
                        @foreach ($footerPages as $page)
                            <li><a href="{{ route('page', $page) }}" class="hover:text-white">{{ $page->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Say hello</p>
                    <ul class="mt-4 space-y-3 text-sm text-cream-100/70">
                        @if ($store['email'])
                            <li class="flex gap-2"><x-heroicon-o-envelope class="h-5 w-5 shrink-0 text-rose-300" /><a href="mailto:{{ $store['email'] }}" class="break-all hover:text-white">{{ $store['email'] }}</a></li>
                        @endif
                        @if ($store['phone'])
                            <li class="flex gap-2"><x-heroicon-o-phone class="h-5 w-5 shrink-0 text-rose-300" /><a href="tel:{{ $store['phone'] }}" class="hover:text-white">{{ $store['phone'] }}</a></li>
                        @endif
                        @if ($store['whatsapp'])
                            <li class="flex gap-2"><x-heroicon-o-chat-bubble-left-right class="h-5 w-5 shrink-0 text-rose-300" /><a href="https://wa.me/{{ $store['whatsapp'] }}" target="_blank" rel="noopener" class="hover:text-white">WhatsApp us</a></li>
                        @endif
                        @if ($store['instagram'])
                            <li class="flex gap-2"><x-heroicon-o-camera class="h-5 w-5 shrink-0 text-rose-300" /><a href="{{ $store['instagram'] }}" target="_blank" rel="noopener" class="hover:text-white">Instagram</a></li>
                        @endif
                        @if ($store['address'])
                            <li class="flex gap-2"><x-heroicon-o-map-pin class="h-5 w-5 shrink-0 text-rose-300" /><span>{{ $store['address'] }}</span></li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <div class="relative border-t border-white/10">
            <div class="shell flex flex-col items-center justify-between gap-4 py-6 text-xs text-cream-100/50 sm:flex-row">
                <p>© {{ now()->year }} {{ $store['name'] }} · Handmade with <span class="text-rose-400">♥</span> in India</p>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @foreach (['UPI', 'Cards', 'Net banking', 'Wallets'] as $pay)
                        <span class="rounded-md bg-white/10 px-2.5 py-1 font-semibold text-cream-100/70">{{ $pay }}</span>
                    @endforeach
                    <span class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 font-semibold text-cream-100/70"><x-heroicon-m-lock-closed class="h-3.5 w-3.5" /> Secure by Razorpay</span>
                </div>
            </div>
        </div>
    </footer>

    {{-- ── WhatsApp ─────────────────────────────────────────────── --}}
    @if ($store['whatsapp'])
        <a href="https://wa.me/{{ $store['whatsapp'] }}?text={{ rawurlencode('Hi '.$store['name'].'! I have a question about a gift.') }}"
           target="_blank" rel="noopener" aria-label="Chat on WhatsApp"
           class="fixed bottom-5 right-5 z-40 grid h-14 w-14 place-items-center rounded-full bg-[#25d366] text-white shadow-[0_14px_30px_-10px_rgba(37,211,102,.8)] transition hover:scale-110">
            <svg viewBox="0 0 24 24" class="h-7 w-7" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4zM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z"/></svg>
        </a>
    @endif

    {{-- ── Toasts ───────────────────────────────────────────────── --}}
    <div x-data="toasts" @toast.window="push($event.detail)" aria-live="polite"
         class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-3 px-4">
        <template x-for="t in items" :key="t.id">
            <div x-show="t.show" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 scale-95"
                 class="shop-toast pointer-events-auto flex w-full max-w-md items-start gap-3 overflow-hidden rounded-3xl bg-gradient-to-br from-plum-900 to-plum-800 p-4 pr-3 text-white shadow-2xl ring-1 ring-white/10">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full"
                      :class="t.type === 'error' ? 'bg-rose-500/25 text-rose-200' : 'bg-emerald-400/20 text-emerald-200'">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path x-show="t.type !== 'error'" d="M5 12.5l4.5 4.5L19 7.5" />
                        <path x-show="t.type === 'error'" d="M7 7l10 10M17 7L7 17" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1 pt-0.5">
                    <p class="text-[0.65rem] font-bold uppercase tracking-[0.16em]" :class="t.type === 'error' ? 'text-rose-300' : 'text-emerald-300'" x-text="t.type === 'error' ? 'Couldn’t do that' : 'Done'"></p>
                    <p class="font-display text-base font-semibold leading-snug" x-text="t.title"></p>
                    <p x-show="t.body" class="mt-0.5 text-sm text-white/70" x-text="t.body"></p>
                    <a x-show="t.link" :href="t.link" class="mt-2 inline-flex text-sm font-semibold text-gold-200 underline underline-offset-4" x-text="t.linkText || 'View'"></a>
                </div>
                <button class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-white/60 hover:bg-white/10 hover:text-white" @click="t.show = false" aria-label="Close">
                    <x-heroicon-m-x-mark class="h-4 w-4" />
                </button>
            </div>
        </template>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
