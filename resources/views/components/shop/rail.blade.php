@props(['products'])
<div x-data="rail" class="relative">
    <div x-ref="track" class="scrollbar-none -mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-4 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0">
        @foreach ($products as $product)
            <x-shop.product-card :product="$product" class="w-[46%] shrink-0 snap-start sm:w-[31%] lg:w-[23.5%]" />
        @endforeach
    </div>
    @if ($products->count() > 4)
        <button type="button" @click="scroll(-1)" class="absolute -left-5 top-1/3 hidden h-11 w-11 place-items-center rounded-full bg-white shadow-lift hover:text-rose-600 lg:grid" aria-label="Scroll left"><x-heroicon-m-chevron-left class="h-5 w-5" /></button>
        <button type="button" @click="scroll(1)" class="absolute -right-5 top-1/3 hidden h-11 w-11 place-items-center rounded-full bg-white shadow-lift hover:text-rose-600 lg:grid" aria-label="Scroll right"><x-heroicon-m-chevron-right class="h-5 w-5" /></button>
    @endif
</div>
