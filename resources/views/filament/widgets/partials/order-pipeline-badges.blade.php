@if ($needsAction > 0)
    <x-filament::badge color="primary" icon="heroicon-m-bolt">{{ $needsAction }} need your hands</x-filament::badge>
@endif
<x-filament::badge color="success" icon="heroicon-m-heart">{{ $deliveredThisWeek }} delivered this week</x-filament::badge>
