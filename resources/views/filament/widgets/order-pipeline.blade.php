<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <span class="gol-display text-lg">The order journey</span>
        </x-slot>

        <x-slot name="description">
            From “yes!” to the doorstep. Tap a stage to open those orders.
        </x-slot>

        {{-- Beside the heading from sm up; on phones the badges would squeeze the description to a word per line, so they sit below it. --}}
        <x-slot name="headerEnd">
            <div class="hidden flex-wrap items-center justify-end gap-2 sm:flex">@include('filament.widgets.partials.order-pipeline-badges')</div>
        </x-slot>

        <div class="mb-3 flex flex-wrap items-center gap-2 sm:hidden">@include('filament.widgets.partials.order-pipeline-badges')</div>

        <div class="gol-pipeline pt-2">
            @foreach ($stages as $stage)
                <a href="{{ $stage['url'] }}" wire:navigate class="gol-stage {{ $stage['hot'] ? 'is-hot' : '' }}">
                    <span class="gol-stage-orb">{{ $stage['emoji'] }}</span>
                    <span class="gol-stage-count text-gray-950 dark:text-white">{{ $stage['count'] }}</span>
                    <span class="mt-1 text-xs font-medium text-gray-500 dark:text-gray-400">{{ $stage['label'] }}</span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
