{{-- Order status hero + journey timeline. Used by /track and My Orders. --}}
@php
    use App\Enums\OrderStatus;
    $journey = collect(OrderStatus::journey());
    $history = $order->statusHistory->sortBy('created_at');
    $reachedAt = fn (OrderStatus $s) => $history->first(fn ($h) => ($h->to_status?->value ?? $h->to_status) === $s->value)?->created_at;
    $hasPhotos = $history->contains(fn ($h) => ($h->to_status?->value ?? $h->to_status) === OrderStatus::WaitingForPhotos->value) || $order->status === OrderStatus::WaitingForPhotos;
    if (! $hasPhotos) { $journey = $journey->reject(fn ($s) => $s === OrderStatus::WaitingForPhotos)->values(); }
    $current = $journey->search($order->status);
    $closed = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded, OrderStatus::PaymentFailed, OrderStatus::PendingPayment], true);
    $shipment = $order->latestShipment;
    $deliverBy = $order->deliver_by;
    $headline = [
        'pending_payment' => 'Waiting for payment',
        'payment_failed' => 'Payment didn’t go through',
        'confirmed' => 'Order confirmed!',
        'waiting_for_photos' => 'We need your photos',
        'being_made' => 'Being made with love',
        'ready_to_ship' => 'Packed and ready',
        'shipped' => 'On its way',
        'out_for_delivery' => 'Out for delivery today',
        'delivered' => 'Delivered. Hope they loved it!',
        'cancelled' => 'Order cancelled',
        'refunded' => 'Refunded',
    ][$order->status->value] ?? $order->status->getLabel();
@endphp

<div class="space-y-6">
    {{-- Hero --}}
    <div @class(['relative overflow-hidden rounded-[2.25rem] p-7 sm:p-10',
                 'bg-gradient-to-br from-emerald-500 to-emerald-700 text-white' => $order->status === OrderStatus::Delivered,
                 'bg-plum-900 text-white' => ! $closed && $order->status !== OrderStatus::Delivered,
                 'bg-cream-200 text-plum-950' => $closed])>
        <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                <span class="grid h-16 w-16 shrink-0 place-items-center rounded-3xl bg-white/15 text-3xl ring-1 ring-white/20">{{ $order->status->emoji() }}</span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] opacity-70">Order {{ $order->order_number }}</p>
                    <h1 class="mt-1 font-display text-3xl font-semibold sm:text-4xl">{{ $headline }}</h1>
                    <p class="mt-1 text-sm opacity-75">Placed {{ $order->placed_at?->format('D, j M Y, g:i A') }}</p>
                </div>
            </div>
            @if (! $closed && $order->status !== OrderStatus::Delivered && $deliverBy)
                <div class="rounded-3xl bg-white/10 px-6 py-4 text-right ring-1 ring-white/15">
                    <p class="text-xs font-semibold uppercase tracking-wider opacity-70">Arriving by</p>
                    <p class="font-display text-2xl font-semibold">{{ $deliverBy->format('D, j M') }}</p>
                </div>
            @elseif ($order->delivered_at)
                <div class="rounded-3xl bg-white/15 px-6 py-4 text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider opacity-80">Delivered on</p>
                    <p class="font-display text-2xl font-semibold">{{ $order->delivered_at->format('D, j M') }}</p>
                </div>
            @endif
        </div>
    </div>

    @if (! $closed)
        {{-- Journey --}}
        <div class="card p-6 sm:p-8">
            <ol class="relative grid gap-6 sm:gap-2 sm:[grid-template-columns:repeat(var(--steps),minmax(0,1fr))]" style="--steps: {{ $journey->count() }}">
                @foreach ($journey as $i => $step)
                    @php
                        $done = $current !== false && $i <= $current;
                        $now = $current === $i;
                        $at = $reachedAt($step);
                    @endphp
                    <li class="relative flex gap-4 sm:flex-col sm:items-center sm:gap-3 sm:text-center">
                        @unless ($loop->last)
                            <span @class(['absolute left-5 top-11 h-[calc(100%-1rem)] w-0.5 sm:left-1/2 sm:top-5 sm:h-0.5 sm:w-full',
                                          'bg-gradient-to-b from-rose-500 to-rose-400 sm:bg-gradient-to-r' => $current !== false && $i < $current,
                                          'bg-plum-900/10' => ! ($current !== false && $i < $current)])></span>
                        @endunless
                        <span @class(['relative z-10 grid h-10 w-10 shrink-0 place-items-center rounded-full text-lg transition',
                                      'bg-rose-600 text-white shadow-glow ring-4 ring-rose-100' => $now,
                                      'bg-rose-500 text-white' => $done && ! $now,
                                      'bg-cream-200 text-plum-900/30' => ! $done])>
                            @if ($done && ! $now) <x-heroicon-m-check class="h-5 w-5" /> @else <span class="text-base">{{ $step->emoji() }}</span> @endif
                            @if ($now)<span class="absolute inset-0 animate-ping rounded-full bg-rose-400 opacity-30"></span>@endif
                        </span>
                        <div>
                            <p @class(['text-sm font-semibold', 'text-plum-900/40' => ! $done])>{{ $step->getLabel() }}</p>
                            <p class="text-xs text-plum-900/50">
                                @if ($at) {{ $at->format('j M, g:i A') }}
                                @elseif ($step === OrderStatus::Delivered && $deliverBy) Expected {{ $deliverBy->format('j M') }}
                                @endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Items --}}
        <div class="card p-6 lg:col-span-7">
            <p class="font-display text-lg font-semibold">In this order</p>
            <ul class="mt-4 divide-y divide-plum-900/5">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-4 py-3">
                        <img src="{{ $item->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) : asset('images/placeholder-gift.svg') }}" alt="" loading="lazy" decoding="async" class="h-14 w-14 rounded-2xl object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $item->product_name }}</p>
                            <p class="text-xs text-plum-900/50">{{ $item->variant_label ? $item->variant_label.' · ' : '' }}Qty {{ $item->qty }}</p>
                        </div>
                        <p class="text-sm font-semibold">{{ inr($item->line_total) }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 flex justify-between border-t border-dashed border-plum-900/10 pt-3 text-sm font-semibold"><span>Total</span><span>{{ inr($order->grand_total) }}</span></div>
        </div>

        {{-- Courier --}}
        <div class="card p-6 lg:col-span-5">
            <p class="font-display text-lg font-semibold">Delivery</p>
            @if ($shipment)
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-plum-900/55">Courier</dt><dd class="font-semibold">{{ $shipment->courier_name }}</dd></div>
                    @if ($shipment->awb_number)<div class="flex justify-between gap-3"><dt class="text-plum-900/55">Tracking no.</dt><dd class="font-mono font-semibold">{{ $shipment->awb_number }}</dd></div>@endif
                </dl>
                @if ($shipment->tracking_url)
                    <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener" class="btn-dark btn-sm mt-5 w-full">Track on courier site <x-heroicon-m-arrow-top-right-on-square class="h-4 w-4" /></a>
                @endif
            @elseif ($order->deliveryPartner ?? false)
                <p class="mt-3 text-sm text-plum-900/65">Our own delivery partner will bring it to you{{ $deliverBy ? ' by '.$deliverBy->format('D, j M') : '' }}.</p>
            @else
                <p class="mt-3 text-sm text-plum-900/65">Tracking details appear here as soon as your gift ships.</p>
            @endif
            <p class="mt-5 text-xs text-plum-900/50">Shipping to {{ $order->shipping_address['city'] ?? '' }} {{ $order->shipping_address['pincode'] ?? '' }}</p>
        </div>
    </div>
</div>
