@php
    $price = (float) $price;
    $mrp = (float) $mrp;
    $off = $price > 0 && $mrp > $price ? (int) round((1 - $price / $mrp) * 100) : null;
@endphp

<div class="gol-preview-card">
    <div class="gol-preview-art">
        @if ($image)
            <img src="{{ $image }}" alt="">
        @else
            <div class="text-center">
                <div class="text-5xl drop-shadow-sm">🎁</div>
                <p class="mt-2 text-[0.7rem] font-medium uppercase tracking-[0.2em] text-rose-900/50">Cover photo</p>
            </div>
        @endif

        @if ($off)
            <span class="absolute left-3 top-3 rounded-full bg-rose-600 px-2.5 py-1 text-[0.7rem] font-bold text-white shadow-lg shadow-rose-600/30">{{ $off }}% OFF</span>
        @endif

        <span class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full bg-white/90 text-rose-500 shadow">♡</span>

        @if ($personalized)
            <span class="absolute bottom-3 left-3 rounded-full bg-white/90 px-2.5 py-1 text-[0.68rem] font-semibold text-rose-700 shadow">✍️ Personalise it</span>
        @endif
    </div>

    <div class="p-4">
        @if ($category)
            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-gold-600">{{ $category }}</p>
        @endif

        <p class="gol-display mt-1 line-clamp-2 text-base font-semibold leading-snug text-gray-950 dark:text-white">
            {{ filled($name) ? $name : 'Your lovely product name' }}
        </p>

        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-lg font-bold text-gray-950 dark:text-white">{{ $price > 0 ? inr($price, false) : '₹—' }}</span>
            @if ($off)
                <span class="text-sm text-gray-400 line-through">{{ inr($mrp, false) }}</span>
            @endif
        </div>

        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            @if ($madeToOrder)
                🎨 Handmade for you · ready in {{ $days ?: 3 }} days
            @else
                🚚 Ships in 1–2 days
            @endif
        </p>

        <div class="mt-3 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 py-2 text-center text-sm font-semibold text-white shadow-md shadow-rose-600/25">
            Add to cart
        </div>
    </div>
</div>

<p class="mt-3 text-center text-[0.7rem] text-gray-400">Live preview · updates as you type</p>
