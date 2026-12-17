@php
    use App\Enums\OrderStatus;

    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $status = $order->status;
    $times = $order->statusTimes();

    // "Waiting for photos" only appears in the journey if the order actually went through it.
    $steps = collect(OrderStatus::journey())
        ->reject(fn (OrderStatus $s) => $s === OrderStatus::WaitingForPhotos
            && ! isset($times[$s->value]) && $status !== OrderStatus::WaitingForPhotos)
        ->values();

    $currentIndex = $steps->search($status);
    $offPath = $currentIndex === false;
    $expected = in_array($order->deliverByState(), ['delivered', 'closed'], true) ? null : $order->deliver_by;

    $banner = match ($status) {
        OrderStatus::PendingPayment => ['⏳', 'Waiting for payment', 'The customer has not finished paying yet. Unpaid orders are released after 30 minutes.', 'bg-gray-50 text-gray-700 ring-gray-200 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10'],
        OrderStatus::PaymentFailed => ['⚠️', 'Payment failed', 'Stock has been released. If the customer pays later, you can confirm the order again.', 'bg-danger-50 text-danger-700 ring-danger-200 dark:bg-danger-500/10 dark:text-danger-300 dark:ring-danger-500/20'],
        OrderStatus::Cancelled => ['❌', 'Cancelled', ($order->cancelled_at ? 'On '.$order->cancelled_at->format('j M Y, g:i A').'. ' : '').'Stock was returned to the shelf.', 'bg-danger-50 text-danger-700 ring-danger-200 dark:bg-danger-500/10 dark:text-danger-300 dark:ring-danger-500/20'],
        OrderStatus::Refunded => ['💸', 'Refunded', inr($order->amountRefunded()).' returned to the customer.', 'bg-warning-50 text-warning-700 ring-warning-200 dark:bg-warning-500/10 dark:text-warning-300 dark:ring-warning-500/20'],
        default => null,
    };
@endphp

@if ($banner)
    <div class="mb-5 flex items-start gap-3 rounded-2xl p-4 ring-1 {{ $banner[3] }}">
        <span class="text-2xl leading-none">{{ $banner[0] }}</span>
        <div>
            <p class="font-semibold">{{ $banner[1] }}</p>
            <p class="mt-0.5 text-sm opacity-80">{{ $banner[2] }}</p>
        </div>
    </div>
@endif

@if ($status === OrderStatus::WaitingForPhotos || $order->isMissingPhotos())
    <div class="mb-5 flex items-start gap-3 rounded-2xl bg-warning-50 p-4 text-warning-800 ring-1 ring-warning-200 dark:bg-warning-500/10 dark:text-warning-200 dark:ring-warning-500/20">
        <span class="text-2xl leading-none">📸</span>
        <div>
            <p class="font-semibold">Photos still needed</p>
            <p class="mt-0.5 text-sm opacity-80">The customer can upload them from My Orders. Production can start once they arrive.</p>
        </div>
    </div>
@endif

<div class="gol-journey">
    @foreach ($steps as $i => $step)
        @php
            $reached = isset($times[$step->value]);
            $done = $offPath ? $reached : ($i < $currentIndex || ($i === $currentIndex && $status === OrderStatus::Delivered));
            $current = ! $offPath && $i === $currentIndex && $status !== OrderStatus::Delivered;
        @endphp

        <div @class(['gol-journey-step', 'is-done' => $done, 'is-current' => $current])>
            <span class="gol-journey-dot">{{ $step->emoji() }}</span>
            <span @class([
                'mt-2 text-xs font-semibold',
                'text-gray-950 dark:text-white' => $done || $current,
                'text-gray-400 dark:text-gray-500' => ! $done && ! $current,
            ])>{{ $step->getLabel() }}</span>
            <span class="mt-0.5 text-[0.68rem] leading-tight text-gray-500 dark:text-gray-400">
                @if ($reached)
                    {{ $times[$step->value]->format('j M, g:i A') }}
                @elseif ($step === OrderStatus::Delivered && $expected)
                    By {{ $expected->format('D, j M') }}
                @elseif ($current)
                    Now
                @endif
            </span>
        </div>
    @endforeach
</div>
