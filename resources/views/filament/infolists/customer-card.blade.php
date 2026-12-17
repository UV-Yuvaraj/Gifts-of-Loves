@php
    /** @var \App\Models\User $customer */
    $customer = $getRecord();
    $orders = $customer->orders_count ?? $customer->orders()->count();
    $spent = (float) ($customer->total_spent ?? 0);
    $avg = $orders ? $spent / max(1, $orders) : 0;
    $tier = match (true) {
        $spent >= 15000 => ['💎', 'Treasured customer'],
        $spent >= 5000 => ['🌹', 'Loyal customer'],
        $orders > 0 => ['🌱', 'Growing relationship'],
        default => ['✨', 'New here'],
    };
@endphp

<div class="flex flex-col gap-6 sm:flex-row sm:items-center">
    <img src="{{ filament()->getUserAvatarUrl($customer) }}" alt="" class="h-20 w-20 rounded-full shadow-lg ring-4 ring-white dark:ring-gray-900">

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="gol-display text-2xl font-semibold text-gray-950 dark:text-white">{{ $customer->name }}</h3>
            <x-filament::badge :color="$customer->status->getColor()">{{ $customer->status->getLabel() }}</x-filament::badge>
        </div>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            {{ $customer->email }}
            @if ($customer->email_verified_at) <span title="Email verified">✅</span> @endif
            @if ($customer->phone) · {{ $customer->phone }} @if ($customer->phone_verified_at) <span title="Phone verified">✅</span> @endif @endif
        </p>
        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
            {{ $tier[0] }} {{ $tier[1] }} · since {{ $customer->created_at->format('M Y') }}
        </p>
        @if ($customer->date_of_birth)
            @php($days = $customer->daysToBirthday())
            <p class="ml-1 mt-2 inline-flex items-center gap-1.5 rounded-full bg-gold-50 px-3 py-1 text-xs font-semibold text-gold-700 dark:bg-gold-500/10 dark:text-gold-300">
                🎂 {{ $customer->date_of_birth->format('j F') }}
                · {{ $days === 0 ? 'Today!' : ($days === 1 ? 'tomorrow' : "in {$days} days") }}
                @unless ($customer->birthday_wishes) · wishes off @endunless
            </p>
        @endif
    </div>
</div>

<div class="mt-6 grid grid-cols-3 gap-3">
    @foreach ([['Orders', number_format($orders)], ['Lifetime spend', inr($spent, false)], ['Average order', inr($avg, false)]] as [$label, $value])
        <div class="rounded-2xl bg-gradient-to-br from-rose-50 to-amber-50/60 p-4 ring-1 ring-rose-100 dark:from-white/5 dark:to-white/0 dark:ring-white/10">
            <p class="text-[0.7rem] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</p>
            <p class="gol-display mt-1 text-xl font-semibold text-gray-950 dark:text-white sm:text-2xl">{{ $value }}</p>
        </div>
    @endforeach
</div>
