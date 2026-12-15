@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $shipment = $order->shipments->first();
@endphp

@if ($shipment)
    <div class="rounded-2xl bg-gradient-to-br from-sky-50 to-violet-50 p-4 ring-1 ring-sky-100 dark:from-sky-500/10 dark:to-violet-500/10 dark:ring-white/10">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-300">{{ $shipment->courier_name }}</p>
                @if ($shipment->awb_number)
                    <p class="mt-1 font-mono text-lg font-semibold tracking-wide text-gray-950 dark:text-white">{{ $shipment->awb_number }}</p>
                @endif
            </div>
            <span class="text-3xl">🚚</span>
        </div>

        <div class="mt-3 space-y-1 text-sm text-gray-600 dark:text-gray-300">
            @if ($shipment->shipped_at)
                <p>Shipped {{ $shipment->shipped_at->format('j M, g:i A') }}</p>
            @endif
            @if ($shipment->delivered_at)
                <p class="font-medium text-success-600 dark:text-success-400">Delivered {{ $shipment->delivered_at->format('j M, g:i A') }}</p>
            @elseif ($shipment->expected_delivery_at)
                <p>Expected by {{ $shipment->expected_delivery_at->format('l, j M') }}</p>
            @endif
        </div>

        @if ($shipment->tracking_url)
            <x-filament::button tag="a" :href="$shipment->tracking_url" target="_blank" size="sm" color="sky" icon="heroicon-m-arrow-top-right-on-square" icon-position="after" class="mt-4 w-full">
                Track on courier site
            </x-filament::button>
        @endif
    </div>

    @if ($shipment->events->isNotEmpty())
        <ul class="mt-4 space-y-3">
            @foreach ($shipment->events as $event)
                <li class="flex gap-3 text-sm">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-sky-400"></span>
                    <div>
                        <p class="font-medium text-gray-950 dark:text-white">{{ $event->status }}@if ($event->location) · <span class="font-normal text-gray-500">{{ $event->location }}</span>@endif</p>
                        @if ($event->description)<p class="text-gray-500 dark:text-gray-400">{{ $event->description }}</p>@endif
                        <p class="text-xs text-gray-400">{{ $event->event_time->format('j M, g:i A') }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endif
