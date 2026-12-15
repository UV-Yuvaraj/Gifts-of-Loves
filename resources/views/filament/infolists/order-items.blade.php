@php
    use App\Enums\FieldType;

    /** @var \App\Models\Order $order */
    $order = $getRecord();
@endphp

<div class="divide-y divide-gray-100 dark:divide-white/5">
    @foreach ($order->items as $item)
        @php
            $texts = $item->personalizations->filter(fn ($p) => $p->type !== FieldType::Photo);
            $photos = $item->personalizations->filter(fn ($p) => $p->type === FieldType::Photo);
        @endphp

        <div class="flex gap-4 py-4 first:pt-0 last:pb-0">
            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl bg-gradient-to-br from-rose-100 to-amber-50 shadow-sm ring-1 ring-black/5 dark:from-rose-900/30 dark:to-amber-900/20">
                @if ($item->image_url)
                    <img src="{{ $item->image_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                @else
                    <div class="grid h-full w-full place-items-center text-3xl">🎁</div>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $item->product_name }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if ($item->variant_label) {{ $item->variant_label }} · @endif
                            @if ($item->sku) SKU {{ $item->sku }} · @endif
                            {{ inr($item->unit_price) }} × {{ $item->qty }}
                        </p>
                    </div>
                    <p class="font-semibold text-gray-950 dark:text-white">{{ inr($item->line_total) }}</p>
                </div>

                @if ($texts->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($texts as $p)
                            <span class="gol-chip">
                                <span class="text-gray-500 dark:text-gray-400">{{ $p->field_label }}</span>
                                <b>{{ filled($p->value_text) ? $p->value_text : '—' }}</b>
                            </span>
                        @endforeach
                    </div>
                @endif

                @foreach ($photos as $p)
                    @php $files = $p->file_paths ?? []; $needed = max(1, (int) $p->min_files); @endphp
                    <div class="mt-3">
                        <p class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            📸 {{ $p->field_label }}
                            <span class="font-normal normal-case tracking-normal">· {{ count($files) }} {{ str('photo')->plural(count($files)) }}</span>
                            @if ($p->is_required && count($files) < $needed)
                                <x-filament::badge color="warning" size="sm">{{ $needed - count($files) }} missing</x-filament::badge>
                            @endif
                        </p>

                        @if ($files)
                            <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
                                @foreach ($files as $index => $path)
                                    <a href="{{ $p->photoUrl($index) }}" target="_blank" class="gol-photo-thumb" title="Open full size">
                                        <img src="{{ $p->photoUrl($index) }}" alt="Customer photo {{ $index + 1 }}" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
