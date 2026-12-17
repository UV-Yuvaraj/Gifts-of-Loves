@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $payment = $order->payments->sortByDesc('id')->first();

    $rows = array_filter([
        ['Subtotal', inr($order->subtotal), false],
        (float) $order->discount_total > 0 ? ['Automatic discounts', '− '.inr($order->discount_total), true] : null,
        (float) $order->coupon_discount > 0 ? ['Coupon '.($order->coupon_code ? "“{$order->coupon_code}”" : ''), '− '.inr($order->coupon_discount), true] : null,
        ['Shipping', (float) $order->shipping_total > 0 ? inr($order->shipping_total) : 'Free', false],
        $order->open_box_delivery ? ['Open-box delivery', (float) $order->open_box_fee > 0 ? inr($order->open_box_fee) : 'Free', false] : null,
        (float) $order->tax_total > 0 ? ['GST', inr($order->tax_total), false] : null,
    ]);
@endphp

<dl class="space-y-2 text-sm">
    @foreach ($rows as [$label, $value, $isDiscount])
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
            <dd @class(['font-medium', 'text-success-600 dark:text-success-400' => $isDiscount, 'text-gray-950 dark:text-white' => ! $isDiscount])>{{ $value }}</dd>
        </div>
    @endforeach

    <div class="flex items-baseline justify-between gap-4 border-t border-dashed border-gray-200 pt-3 dark:border-white/10">
        <dt class="font-semibold text-gray-950 dark:text-white">Total</dt>
        <dd class="gol-display text-2xl font-semibold text-gray-950 dark:text-white">{{ inr($order->grand_total) }}</dd>
    </div>
</dl>

<div class="mt-4 flex flex-wrap items-center gap-2">
    <x-filament::badge :color="$order->payment_status->getColor()" :icon="$order->payment_status->getIcon()">
        {{ $order->payment_status->getLabel() }}
    </x-filament::badge>
    <x-filament::badge color="gray">{{ $order->payment_method === 'cod' ? 'Cash on delivery' : 'Razorpay' }}{{ $payment?->method ? ' · '.strtoupper($payment->method) : '' }}</x-filament::badge>
</div>

@if ($payment?->razorpay_payment_id)
    <p class="mt-3 truncate font-mono text-xs text-gray-500 dark:text-gray-400" title="{{ $payment->razorpay_payment_id }}">{{ $payment->razorpay_payment_id }}</p>
@endif

@if ($order->refunds->isNotEmpty())
    <div class="mt-4 space-y-2 rounded-xl bg-warning-50 p-3 dark:bg-warning-500/10">
        <p class="text-xs font-semibold uppercase tracking-wider text-warning-700 dark:text-warning-300">Refunds</p>
        @foreach ($order->refunds as $refund)
            <div class="flex justify-between gap-3 text-sm">
                <span class="text-gray-700 dark:text-gray-300">{{ $refund->created_at->format('j M') }} · {{ $refund->reason ?: 'Refund' }}</span>
                <span class="font-semibold text-warning-700 dark:text-warning-300">{{ inr($refund->amount) }}</span>
            </div>
        @endforeach
    </div>
@endif
