@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $rider = $order->deliveryPartner;
    $logs = $order->deliveryLogs;
    $review = $order->deliveryReview;
@endphp

<div class="space-y-4 text-sm">
    {{-- Promised date --}}
    @php($state = $order->deliverByState())
    @if ($state !== 'closed')
    <div class="gol-deliver-by is-{{ $state }}">
        <x-filament::icon icon="heroicon-m-calendar-days" class="h-5 w-5 shrink-0" />
        <div>
            @if ($state === 'delivered')
                <p class="font-semibold">Delivered {{ $order->delivered_at->format('l, j M') }}</p>
                @if ($order->expected_delivery_at)
                    <p class="text-xs opacity-80">Promised {{ $order->expected_delivery_at->format('D, j M') }}{{ $order->delivered_at->startOfDay()->gt($order->expected_delivery_at) ? ' · arrived late' : ' · on time ✓' }}</p>
                @endif
            @else
                <p class="font-semibold">Deliver by {{ $order->deliver_by->format('l, j M') }}</p>
                <p class="text-xs opacity-80">{{ ['late' => 'Late! Past the promised date', 'today' => 'Due today', 'tomorrow' => 'Due tomorrow', 'soon' => 'In '.today()->diffInDays($order->deliver_by).' days', 'later' => 'In '.today()->diffInDays($order->deliver_by).' days'][$state] }}{{ $order->expected_delivery_at ? '' : ' · estimated' }}</p>
            @endif
        </div>
    </div>
    @endif

    {{-- Rider --}}
    @if ($rider)
        <div class="gol-rider">
            <img
                src="{{ $rider->photo_url ?? app(\App\Filament\AvatarProviders\InitialsAvatarProvider::class)->get($rider) }}"
                alt=""
                loading="lazy"
                decoding="async"
                class="h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-white dark:ring-white/10"
            >
            <div class="min-w-0 flex-1">
                <p class="truncate font-semibold text-gray-950 dark:text-white">{{ $rider->name }}</p>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                    {{ collect([$rider->vehicle_type, $rider->vehicle_number])->filter()->implode(' · ') ?: 'Rider' }}
                    @if ($rider->rating_count)
                        · <span class="text-gold-600">★ {{ number_format((float) $rider->rating_avg, 1) }}</span>
                    @endif
                </p>
            </div>
            <a href="tel:{{ preg_replace('/[^\d+]/', '', $rider->phone) }}" class="gol-rider-call" title="Call {{ $rider->name }}">
                <x-filament::icon icon="heroicon-m-phone" class="h-4 w-4" />
            </a>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ $order->delivery_assignment === 'auto' ? 'Assigned automatically by pincode' : 'Picked by the team' }}
            {{ $order->delivery_assigned_at ? '· '.$order->delivery_assigned_at->diffForHumans() : '' }}
        </p>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 p-3 text-center text-gray-500 dark:border-white/10 dark:text-gray-400">
            No rider yet{{ $order->shipping_pincode ? ' · nobody covers pincode '.$order->shipping_pincode : '' }}.
            <br><span class="text-xs">Use <b>Delivery → Assign rider</b> above.</span>
        </div>
    @endif

    {{-- Open-box --}}
    @if ($order->open_box_delivery)
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge color="violet" icon="heroicon-m-cube-transparent">
                Open-box delivery{{ (float) $order->open_box_fee > 0 ? ' · '.inr($order->open_box_fee) : ' · free' }}
            </x-filament::badge>
            @if ($order->open_box_result)
                <x-filament::badge :color="$order->open_box_result === 'accepted' ? 'success' : 'danger'">
                    {{ $order->open_box_result === 'accepted' ? 'Customer accepted' : 'Customer rejected' }}
                </x-filament::badge>
            @endif
        </div>
    @endif

    {{-- Review --}}
    @if ($review)
        <div class="rounded-xl bg-gold-50/70 p-3 dark:bg-white/5">
            <p>
                <span class="tracking-widest text-gold-500">{{ str_repeat('★', $review->rating) }}</span><span class="tracking-widest text-gray-300 dark:text-gray-600">{{ str_repeat('★', 5 - $review->rating) }}</span>
                <span class="ml-1 text-xs text-gray-500">delivery rating</span>
            </p>
            @if ($review->comment)
                <p class="mt-1 italic text-gray-700 dark:text-gray-200">“{{ $review->comment }}”</p>
            @endif
        </div>
    @endif

    {{-- Log --}}
    @if ($logs->isNotEmpty())
        <ol class="gol-dlog">
            @foreach ($logs->take(8) as $log)
                <li>
                    <span @class(['gol-dlog-dot', 'fi-color-'.$log->event->getColor()]) style="--c-500: var(--{{ $log->event->getColor() }}-500)">
                        <x-filament::icon :icon="$log->event->getIcon()" class="h-3 w-3" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $log->event->getLabel() }}</p>
                        @if ($log->note)
                            <p class="text-xs text-gray-600 dark:text-gray-300">{{ $log->note }}</p>
                        @endif
                        <p class="text-xs text-gray-400">
                            {{ $log->created_at->format('j M, g:i A') }}
                            · {{ $log->source === 'rider' ? ($log->partner?->name ?? 'Rider').' (app)' : ($log->admin?->name ?? 'System') }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
        @if ($logs->count() > 8)
            <p class="text-xs text-gray-400">+ {{ $logs->count() - 8 }} older entries</p>
        @endif
    @endif
</div>
