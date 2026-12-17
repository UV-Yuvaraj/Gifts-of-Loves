@php
    $total ??= 0;
    $mode ??= 'manual';
    $discount = (float) ($discount ?? 0);
    /** @var \Illuminate\Support\Collection<\App\Models\Product> $products */
    $shown = $products->count();
@endphp

<div class="gol-collection-preview">
    <div class="gol-collection-preview-head">
        <span class="gol-collection-count">{{ $total }}</span>
        <span>
            {{ str('gift')->plural($total) }}
            {{ $mode === 'rule' ? 'match these rules right now' : 'in this collection' }}
        </span>
        @if ($mode === 'rule')
            <span class="gol-collection-live"><span></span>Live</span>
        @endif
    </div>

    @if ($total === 0)
        <div class="gol-collection-empty">
            <svg viewBox="0 0 64 64" class="mx-auto h-14 w-14" aria-hidden="true">
                <rect x="10" y="26" width="44" height="28" rx="5" fill="currentColor" opacity=".12" />
                <rect x="6" y="18" width="52" height="11" rx="4" fill="currentColor" opacity=".2" />
                <rect x="29" y="18" width="6" height="36" fill="currentColor" opacity=".35" />
                <path d="M32 19c-9-6-12-11-9-14 2.5-2.5 7-1.5 9 2.5 2-4 6.5-5 9-2.5 3 3 0 8-9 14z" fill="currentColor" opacity=".35" />
            </svg>
            <p class="mt-2 font-medium">{{ $mode === 'rule' ? 'No gifts match yet' : 'Nothing picked yet' }}</p>
            <p class="text-xs">{{ $mode === 'rule' ? 'Loosen a rule to let more gifts in.' : 'Search above, or add a whole category in one go.' }}</p>
        </div>
    @else
        <div class="gol-collection-grid">
            @foreach ($products as $product)
                @php
                    $image = $product->primaryImage?->path
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->primaryImage->path)
                        : asset('images/placeholder-gift.svg');
                    $live = $product->status === \App\Enums\ProductStatus::Active;
                @endphp
                <a
                    href="{{ \App\Filament\Resources\ProductResource::getUrl('edit', ['record' => $product]) }}"
                    target="_blank"
                    class="gol-collection-card"
                    title="Open {{ $product->name }} in a new tab"
                >
                    <span class="gol-collection-img">
                        <img src="{{ $image }}" alt="" loading="lazy">
                        @if ($product->discount_percent)
                            <span class="gol-collection-off">{{ $product->discount_percent }}% off</span>
                        @endif
                        @unless ($live)
                            <span class="gol-collection-flag">{{ $product->status->getLabel() }}</span>
                        @endunless
                    </span>
                    <span class="gol-collection-name">{{ $product->name }}</span>
                    <span class="gol-collection-price">
                        @if ($discount > 0)
                            {{ inr(\App\Models\ProductCollection::priceAfter((float) $product->price, $discount)) }}
                            <s>{{ inr($product->price) }}</s>
                        @else
                            {{ inr($product->price) }}
                            @if ($product->discount_percent)
                                <s>{{ inr($product->compare_at_price) }}</s>
                            @endif
                        @endif
                    </span>
                    @if ($discount > 0)
                        <span class="gol-collection-stock">MRP {{ inr($product->compare_at_price ?: $product->price) }} · extra {{ rtrim(rtrim(number_format($discount, 2), '0'), '.') }}% off</span>
                    @endif
                    <span @class([
                        'gol-collection-stock',
                        'is-out' => $product->track_stock && ! $product->is_made_to_order && $product->stock_qty <= 0,
                    ])>{{ $product->stockLabel() }}</span>
                </a>
            @endforeach
        </div>

        @if ($total > $shown)
            <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">+ {{ $total - $shown }} more</p>
        @endif
    @endif
</div>
