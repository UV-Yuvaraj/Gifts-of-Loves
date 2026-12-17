<x-filament-panels::page>
    @php
        $summary = $this->summary;
        $counts = $this->counts;
    @endphp

    {{-- Today at a glance --}}
    <div class="gol-rider-stats">
        <div><span>{{ $summary['pickup'] }}</span>to pick up</div>
        <div><span>{{ $summary['road'] }}</span>on the road</div>
        <div><span>{{ $summary['today'] }}</span>delivered today</div>
        <div class="is-cash"><span>{{ inr_short($summary['cash']) }}</span>cash to collect</div>
    </div>

    {{-- Tabs --}}
    <div class="gol-rider-tabs" role="tablist">
        @foreach (\App\Filament\Rider\Pages\MyDeliveries::TABS as $key => $label)
            <button
                type="button"
                role="tab"
                wire:click="setTab('{{ $key }}')"
                @class(['is-active' => $tab === $key])
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
            >
                {{ $label }}
                @if ($counts[$key])
                    <b>{{ $counts[$key] }}</b>
                @endif
            </button>
        @endforeach
    </div>

    <div class="gol-rider-list" wire:loading.class="opacity-60">
        @forelse ($this->orders as $order)
            @php
                $address = $order->shipping_address ?? [];
                $line = $order->shipping_address_line;
                $phone = preg_replace('/[^\d+]/', '', (string) $order->customer_phone);
                $cash = \App\Filament\Rider\Pages\MyDeliveries::cashToCollect($order);
                $last = $order->deliveryLogs->first();
                $rejected = $order->open_box_result === 'rejected';
                $onRoad = in_array($order->status, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::OutForDelivery], true);
            @endphp

            <article @class(['gol-drop', 'is-road' => $order->status === \App\Enums\OrderStatus::OutForDelivery, 'is-done' => $tab === 'done'])>
                <header class="gol-drop-head">
                    <div class="min-w-0">
                        <p class="gol-drop-number">{{ $order->order_number }}</p>
                        <p class="gol-drop-name">{{ $order->customer_name }}</p>
                    </div>
                    <x-filament::badge :color="$order->status->getColor()" :icon="$order->status->getIcon()">
                        {{ $order->status->getLabel() }}
                    </x-filament::badge>
                </header>

                <p class="gol-drop-address">
                    <x-filament::icon icon="heroicon-m-map-pin" class="h-4 w-4 shrink-0 text-primary-500" />
                    <span>{{ $line }}</span>
                </p>

                @if (filled($address['landmark'] ?? null))
                    <p class="gol-drop-meta">Landmark: {{ $address['landmark'] }}</p>
                @endif

                @php($when = $order->deliverByState())
                <p class="gol-deliver-by is-{{ $when }}">
                    <x-filament::icon icon="heroicon-m-calendar-days" class="h-4 w-4 shrink-0" />
                    @if ($when === 'delivered')
                        Delivered {{ $order->delivered_at->format('D, j M, g:i A') }}
                    @else
                        <span>
                            <b>{{ ['late' => 'Late!', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'soon' => 'Deliver by', 'later' => 'Deliver by'][$when] }}</b>
                            {{ $order->deliver_by->format('l, j M') }}
                        </span>
                    @endif
                </p>

                <div class="gol-drop-chips">
                    @if ($cash > 0)
                        <span class="gol-chip-cash">💵 Collect {{ inr($cash) }}</span>
                    @else
                        <span class="gol-chip-paid">✓ Prepaid</span>
                    @endif
                    @if ($order->open_box_delivery)
                        <span class="gol-chip-openbox">📦 Open-box{{ (float) $order->open_box_fee > 0 ? ' · '.inr($order->open_box_fee) : '' }}{{ $order->open_box_result ? ' · '.$order->open_box_result : '' }}</span>
                    @endif
                    <span class="gol-chip-items">{{ $order->items->sum('qty') }} {{ str('item')->plural($order->items->sum('qty')) }}</span>
                </div>

                <ul class="gol-drop-items">
                    @foreach ($order->items as $item)
                        <li>{{ $item->qty }} × {{ $item->product_name }}{{ $item->variant_label ? ' ('.$item->variant_label.')' : '' }}</li>
                    @endforeach
                </ul>

                @if ($order->customer_note)
                    <p class="gol-drop-note">“{{ $order->customer_note }}”</p>
                @endif

                @if ($last)
                    <p class="gol-drop-meta">
                        Last: {{ $last->event->getLabel() }}{{ $last->note ? ' · '.$last->note : '' }} · {{ $last->created_at->diffForHumans() }}
                    </p>
                @endif

                {{-- Contact --}}
                @if ($tab !== 'done')
                    <div class="gol-drop-contact">
                        @if ($phone)
                            <a href="tel:{{ $phone }}" class="is-call">
                                <x-filament::icon icon="heroicon-m-phone" class="h-4 w-4" /> Call
                            </a>
                            <a href="https://wa.me/{{ \App\Filament\Resources\OrderResource::whatsappNumber($order->customer_phone) }}" target="_blank" rel="noopener" class="is-wa">
                                <x-filament::icon icon="heroicon-m-chat-bubble-oval-left-ellipsis" class="h-4 w-4" /> WhatsApp
                            </a>
                        @endif
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($line) }}" target="_blank" rel="noopener" class="is-map">
                            <x-filament::icon icon="heroicon-m-map" class="h-4 w-4" /> Map
                        </a>
                    </div>
                @endif

                {{-- Next step --}}
                @if ($tab === 'today')
                    <div class="gol-drop-actions">
                        @if ($order->status === \App\Enums\OrderStatus::ReadyToShip)
                            {{ ($this->pickedUpAction)(['order' => $order->id]) }}
                        @elseif ($rejected)
                            {{ ($this->returnedAction)(['order' => $order->id]) }}
                        @else
                            @if ($order->status === \App\Enums\OrderStatus::Shipped)
                                {{ ($this->onTheWayAction)(['order' => $order->id]) }}
                            @endif
                            {{ ($this->deliveredAction)(['order' => $order->id]) }}
                        @endif
                    </div>

                    @if ($onRoad && ! $rejected)
                        <div class="gol-drop-secondary">
                            {{ ($this->notDeliveredAction)(['order' => $order->id]) }}
                            @if ($order->open_box_delivery && ! $order->open_box_result)
                                {{ ($this->openBoxRejectedAction)(['order' => $order->id]) }}
                            @endif
                            {{ ($this->returnedAction)(['order' => $order->id]) }}
                        </div>
                    @endif

                    <div class="mt-1 text-right">
                        {{ ($this->noteAction)(['order' => $order->id]) }}
                    </div>
                @elseif ($tab === 'upcoming')
                    <p class="gol-drop-meta">Still in the studio. It shows under “To deliver” when it’s packed.</p>
                @endif
            </article>
        @empty
            <div class="gol-rider-empty">
                <p class="text-4xl">{{ $tab === 'done' ? '🌙' : '🛵' }}</p>
                <p class="mt-2 font-semibold text-gray-800 dark:text-gray-100">
                    {{ match ($tab) { 'upcoming' => 'Nothing being made for you yet', 'done' => 'No deliveries in the last 2 weeks', default => 'All clear for now' } }}
                </p>
                <p class="text-sm text-gray-500">New orders for your pincodes appear here automatically.</p>
            </div>
        @endforelse
    </div>

</x-filament-panels::page>
