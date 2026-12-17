@props(['eyebrow' => null, 'title', 'lead' => null, 'quote' => 'Every gift we make starts with a name, a date, or a memory.'])

{{-- Two-panel card for sign-in pages: a warm story on the left, the form on the right. --}}
<div class="shell py-8 sm:py-14">
    <div class="mx-auto grid max-w-5xl overflow-hidden rounded-[2.5rem] bg-white shadow-lift ring-1 ring-plum-900/5 lg:grid-cols-[1.05fr_1fr]">

        {{-- Story panel --}}
        <div class="relative isolate overflow-hidden bg-plum-900 px-8 py-10 text-cream-50 sm:px-12 lg:py-14">
            <div class="absolute -left-24 -top-24 -z-10 h-72 w-72 rounded-full bg-rose-500/40 blur-3xl"></div>
            <div class="absolute -bottom-28 right-0 -z-10 h-80 w-80 rounded-full bg-gold-500/25 blur-3xl"></div>
            <svg class="absolute inset-0 -z-10 h-full w-full opacity-[0.07]" aria-hidden="true">
                <defs><pattern id="auth-dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="currentColor" /></pattern></defs>
                <rect width="100%" height="100%" fill="url(#auth-dots)" />
            </svg>

            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-cream-50/80 hover:text-white">
                <x-heroicon-m-arrow-left class="h-4 w-4" /> Back to the shop
            </a>

            {{-- Polaroid stack (hidden on small phones to keep the form first) --}}
            <div class="relative mx-auto mt-10 hidden h-64 w-full max-w-xs sm:block">
                <div class="absolute left-2 top-6 w-40 -rotate-[9deg] rounded-md bg-white p-2 pb-8 shadow-2xl transition duration-500 hover:-rotate-3 motion-safe:animate-float">
                    <div class="grid aspect-square place-items-center rounded-sm bg-gradient-to-br from-rose-200 via-rose-100 to-gold-100 text-5xl">💐</div>
                    <p class="absolute inset-x-0 bottom-1.5 text-center font-script text-xl text-plum-900">for Amma</p>
                </div>
                <div class="absolute right-0 top-0 w-40 rotate-[7deg] rounded-md bg-white p-2 pb-8 shadow-2xl transition duration-500 hover:rotate-2 motion-safe:animate-float [animation-delay:1.2s]">
                    <div class="grid aspect-square place-items-center rounded-sm bg-gradient-to-br from-gold-100 via-cream-100 to-rose-100 text-5xl">🎂</div>
                    <p class="absolute inset-x-0 bottom-1.5 text-center font-script text-xl text-plum-900">20 · 06 · 2019</p>
                </div>
                <div class="absolute bottom-0 left-1/2 grid h-24 w-24 -translate-x-1/2 place-items-center rounded-full bg-gold-500 text-plum-950 shadow-glow ring-4 ring-plum-900">
                    <svg viewBox="0 0 100 100" class="absolute inset-0 h-full w-full motion-safe:animate-[spin_18s_linear_infinite]" aria-hidden="true">
                        <defs><path id="seal-path" d="M50,50 m-36,0 a36,36 0 1,1 72,0 a36,36 0 1,1 -72,0" /></defs>
                        <text class="fill-plum-950 text-[10.5px] font-bold uppercase tracking-[0.2em]"><textPath href="#seal-path">made with love · made with love ·</textPath></text>
                    </svg>
                    <x-heroicon-s-heart class="h-8 w-8 text-rose-700" />
                </div>
            </div>

            <blockquote class="mt-8 font-display text-2xl italic leading-snug text-cream-50 sm:text-3xl lg:mt-10">“{{ $quote }}”</blockquote>

            <ul class="mt-8 hidden space-y-3 text-sm text-cream-50/80 sm:block">
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/10"><x-heroicon-o-shopping-bag class="h-4 w-4 text-gold-300" /></span> Your cart and photos come with you</li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/10"><x-heroicon-o-truck class="h-4 w-4 text-gold-300" /></span> Follow every gift from our desk to their door</li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/10"><x-heroicon-o-cake class="h-4 w-4 text-gold-300" /></span> A little birthday surprise, every year</li>
            </ul>
        </div>

        {{-- Form panel --}}
        <div class="relative px-6 py-10 sm:px-12 lg:py-14">
            @if ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="mt-2 font-display text-4xl font-semibold leading-tight sm:text-[2.6rem]">{!! $title !!}</h1>
            @if ($lead)
                <p class="mt-3 text-plum-900/65">{{ $lead }}</p>
            @endif

            @if (session('status'))
                <div class="mt-6 flex items-start gap-3 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    <x-heroicon-s-check-circle class="mt-0.5 h-5 w-5 flex-none text-emerald-500" /> {{ session('status') }}
                </div>
            @endif

            <div class="mt-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
