<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <x-slot name="heading">Running low</x-slot>
        <x-slot name="description">At or below {{ $threshold }} in stock</x-slot>
        <x-slot name="headerEnd">
            <x-filament::link :href="$allUrl" size="sm" icon="heroicon-m-arrow-right" icon-position="after">See all</x-filament::link>
        </x-slot>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <div class="text-4xl">🌷</div>
                <p class="mt-3 text-sm font-semibold text-gray-950 dark:text-white">Shelves are full</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Nothing is running low right now.</p>
            </div>
        @else
            <ul class="-my-1 divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($products as $product)
                    <li>
                        <a href="{{ $product['url'] }}" wire:navigate class="flex items-center gap-3 py-2.5 transition hover:opacity-80">
                            <div class="h-10 w-10 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-rose-100 to-amber-100 dark:from-rose-900/40 dark:to-amber-900/30">
                                @if ($product['image'])
                                    <img src="{{ $product['image'] }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <div class="grid h-full w-full place-items-center text-base">🎁</div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $product['name'] }}</p>
                                    <span @class([
                                        'shrink-0 text-xs font-bold',
                                        'text-danger-600 dark:text-danger-400' => $product['stock'] <= 0,
                                        'text-warning-600 dark:text-warning-400' => $product['stock'] > 0,
                                    ])>{{ $product['stock'] <= 0 ? 'Sold out' : $product['stock'].' left' }}</span>
                                </div>
                                <div class="gol-meter mt-1.5"><span style="width: {{ $product['percent'] }}%"></span></div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
