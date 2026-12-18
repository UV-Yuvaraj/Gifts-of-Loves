@props(['product', 'eager' => false])
@php
    $offer = app(\App\Services\PriceCalculator::class)->offer($product);
    $images = $product->images->sortByDesc('is_primary')->values();
    $primary = $images->get(0);
    $secondary = $images->get(1);
    $personalized = $product->personalizationFields->isNotEmpty();
    $photo = $product->personalizationFields->contains(fn ($f) => $f->type === \App\Enums\FieldType::Photo);
    $soldOut = ! $product->is_made_to_order && $product->track_stock && $product->stock_qty <= 0;
@endphp
<article {{ $attributes->merge(['class' => 'product-card group']) }}>
    <a href="{{ route('product', $product) }}" class="media block" aria-label="{{ $product->name }}">
        <img src="{{ $primary ? $primary->sizeUrl(800) : asset('images/placeholder-gift.svg') }}" alt="{{ $primary?->alt ?: $product->name }}" @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="primary">
        @if ($secondary)
            <img src="{{ $secondary->sizeUrl(800) }}" alt="" loading="lazy" decoding="async" class="secondary">
        @endif

        <div class="absolute left-3 top-3 flex flex-col items-start gap-1.5">
            @if ($soldOut)
                <span class="badge bg-plum-900 text-white">Sold out</span>
            @elseif ($offer->hasOffer())
                <span class="badge-sale">{{ \Illuminate\Support\Str::limit($offer->offerLabel, 22) }}</span>
            @elseif ($offer->percentOff())
                <span class="badge-sale">{{ $offer->percentOff() }}% off</span>
            @endif
            @if ($product->is_featured)
                <span class="badge-gold">Bestseller</span>
            @endif
        </div>

        @if ($personalized)
            <span class="badge-soft absolute bottom-3 left-3 normal-case tracking-normal">
                @if ($photo) <x-heroicon-m-camera class="h-3.5 w-3.5 text-rose-500" /> Add your photo
                @else <x-heroicon-m-pencil class="h-3.5 w-3.5 text-rose-500" /> Personalise it @endif
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4">
        @if ($product->primaryCategory)
            <p class="text-[0.68rem] font-bold uppercase tracking-[0.16em] text-plum-900/45">{{ $product->primaryCategory->name }}</p>
        @endif
        <h3 class="mt-1 line-clamp-2 text-[0.95rem] font-semibold leading-snug text-plum-950">
            <a href="{{ route('product', $product) }}" class="hover:text-rose-600">{{ $product->name }}</a>
        </h3>
        @if ($product->review_count > 0)
            <div class="mt-1.5 flex items-center gap-1.5 text-xs text-plum-900/55">
                <x-shop.stars :rating="$product->avg_rating" size="h-3.5 w-3.5" />
                <span>({{ $product->review_count }})</span>
            </div>
        @endif
        <div class="mt-auto pt-3">
            <x-shop.price :offer="$offer" />
            @if ($product->is_made_to_order)
                <p class="mt-1 text-xs text-plum-900/50">Ready in {{ $product->production_days ?: 3 }} days</p>
            @endif
        </div>
    </div>
</article>
