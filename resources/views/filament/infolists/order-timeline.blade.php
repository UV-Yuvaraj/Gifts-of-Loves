@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $history = $order->statusHistory->sortByDesc(fn ($h) => $h->created_at->timestamp * 100000 + $h->id);
@endphp

@if ($history->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">No status changes yet.</p>
@else
    <ol class="relative ms-4 border-s-2 border-dashed border-rose-200 dark:border-white/10">
        @foreach ($history as $entry)
            <li class="relative mb-5 ms-6 last:mb-0">
                <span class="absolute -start-[2.4rem] grid h-8 w-8 place-items-center rounded-full bg-white text-sm shadow-sm ring-2 ring-rose-200 dark:bg-gray-900 dark:ring-white/10">
                    {{ $entry->to_status->emoji() }}
                </span>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <x-filament::badge :color="$entry->to_status->getColor()" size="sm">{{ $entry->to_status->getLabel() }}</x-filament::badge>
                    @if ($entry->from_status)
                        <span class="text-xs text-gray-400">from {{ $entry->from_status->getLabel() }}</span>
                    @endif
                    @if ($entry->notify_customer)
                        <span class="text-xs text-gray-400" title="Customer was emailed">· ✉️ emailed</span>
                    @endif
                </div>

                @if ($entry->note)
                    <p class="mt-1.5 text-sm text-gray-700 dark:text-gray-300">{{ $entry->note }}</p>
                @endif

                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $entry->created_at->format('j M Y, g:i A') }} · {{ $entry->changedBy?->name ?? 'System' }}
                </p>
            </li>
        @endforeach
    </ol>
@endif
