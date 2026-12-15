<x-filament-panels::page>
    <x-filament::section compact>
        {{ $this->form }}
    </x-filament::section>

    <p class="-mt-2 text-sm text-gray-500 dark:text-gray-400">
        Showing <b class="text-gray-700 dark:text-gray-200">{{ $from->format('j M Y') }}</b> to <b class="text-gray-700 dark:text-gray-200">{{ $until->format('j M Y') }}</b> · paid, not cancelled
    </p>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($kpis as $kpi)
            <div class="gol-card relative overflow-hidden p-5">
                <span class="absolute -right-2 -top-2 text-5xl opacity-10">{{ $kpi['icon'] }}</span>
                <p class="text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</p>
                <p class="gol-display mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ $kpi['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Top products --}}
        <x-filament::section class="lg:col-span-3" icon="heroicon-o-trophy">
            <x-slot name="heading">Best sellers</x-slot>
            <x-slot name="description">By revenue</x-slot>

            @forelse ($topProducts as $i => $product)
                <div class="flex items-center gap-4 py-2.5">
                    <span @class([
                        'grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold',
                        'bg-gradient-to-br from-amber-300 to-amber-500 text-white shadow' => $i === 0,
                        'bg-gray-200 text-gray-700 dark:bg-white/10 dark:text-gray-200' => $i === 1,
                        'bg-orange-200 text-orange-800 dark:bg-orange-500/20 dark:text-orange-200' => $i === 2,
                        'bg-gray-50 text-gray-500 dark:bg-white/5 dark:text-gray-400' => $i > 2,
                    ])>{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $product['name'] }}</p>
                            <p class="shrink-0 text-sm font-semibold text-gray-950 dark:text-white">{{ inr($product['revenue'], false) }}</p>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                                <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-amber-400" style="width: {{ $product['pct'] }}%"></div>
                            </div>
                            <span class="w-16 shrink-0 text-right text-xs text-gray-500">{{ $product['qty'] }} sold</span>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-gray-500">No sales in this period yet.</p>
            @endforelse
        </x-filament::section>

        <div class="space-y-6 lg:col-span-2">
            {{-- Categories --}}
            <x-filament::section icon="heroicon-o-squares-2x2">
                <x-slot name="heading">Categories</x-slot>

                <div class="space-y-3">
                    @forelse ($topCategories as $category)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-gray-950 dark:text-white">{{ $category['name'] }}</span>
                                <span class="text-gray-500">{{ inr($category['revenue'], false) }}</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                                <div class="h-full rounded-full bg-gradient-to-r from-plum-500 to-rose-400" style="width: {{ $category['pct'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Nothing yet.</p>
                    @endforelse
                </div>
            </x-filament::section>

            {{-- Order status mix --}}
            <x-filament::section icon="heroicon-o-map">
                <x-slot name="heading">Orders by status</x-slot>
                <div class="flex flex-wrap gap-2">
                    @forelse ($statuses as $row)
                        <x-filament::badge :color="$row['status']->getColor()" :icon="$row['status']->getIcon()">
                            {{ $row['status']->getLabel() }} · {{ $row['count'] }}
                        </x-filament::badge>
                    @empty
                        <p class="text-sm text-gray-500">No orders in this period.</p>
                    @endforelse
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- Coupons --}}
    <x-filament::section icon="heroicon-o-ticket">
        <x-slot name="heading">Coupon performance</x-slot>

        @if ($coupons->isEmpty())
            <p class="text-sm text-gray-500">No coupons were used in this period.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 pe-4 font-semibold">Code</th>
                            <th class="py-2 pe-4 text-right font-semibold">Uses</th>
                            <th class="py-2 pe-4 text-right font-semibold">Discount given</th>
                            <th class="py-2 text-right font-semibold">Sales driven</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($coupons as $coupon)
                            <tr>
                                <td class="py-2.5 pe-4 font-mono font-bold text-primary-600 dark:text-primary-400">{{ $coupon->code }}</td>
                                <td class="py-2.5 pe-4 text-right">{{ $coupon->uses }}</td>
                                <td class="py-2.5 pe-4 text-right">{{ inr($coupon->discount, false) }}</td>
                                <td class="py-2.5 text-right font-semibold text-gray-950 dark:text-white">{{ inr($coupon->sales, false) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
