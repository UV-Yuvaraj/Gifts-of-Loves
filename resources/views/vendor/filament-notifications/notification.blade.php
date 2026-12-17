{{--
    Gifts of Loves toast. Replaces Filament's notification card everywhere (admin and rider app):
    an animated status seal, a short eyebrow, the message and a timer ribbon that pauses on hover.
    Inline notifications (the bell's database list) keep Filament's own layout.
--}}
@php
    use Filament\Support\Enums\Alignment;
    use Filament\Support\Enums\VerticalAlignment;
    use Filament\Notifications\Livewire\Notifications;
    use Illuminate\Support\Arr;

    $color = $getColor() ?? 'gray';
    $isInline = $isInline();
    $status = $getStatus();
    $title = $getTitle();
    $hasTitle = filled($title);
    $date = $getDate();
    $hasDate = filled($date);
    $body = $getBody();
    $hasBody = filled($body);

    $tone = $status ?? (in_array($color, ['success', 'danger', 'warning', 'info'], true) ? $color : 'info');
    $duration = $notification->getDuration();
    $timed = is_numeric($duration) && $duration > 0;

    $eyebrow = match ($tone) {
        'success' => 'Done',
        'danger' => 'Couldn’t do that',
        'warning' => 'Take a look',
        default => 'Good to know',
    };

    // A notification with its own icon (a gift, a truck…) and no status keeps that icon in the seal.
    $customIcon = $status ? null : $getIcon();
@endphp

@if ($isInline)
    <x-filament-notifications::notification
        :notification="$notification"
        x-transition:enter-start="opacity-0"
        x-transition:leave-end="opacity-0"
        class="fi-no-notification fi-inline w-full overflow-hidden transition duration-300"
    >
        <div class="flex w-full gap-3 p-4">
            @if ($icon = $getIcon())
                <x-filament-notifications::icon :color="$getIconColor()" :icon="$icon" :size="$getIconSize()" />
            @endif

            <div class="mt-0.5 grid flex-1">
                @if ($hasTitle)
                    <x-filament-notifications::title>{{ str($title)->sanitizeHtml()->toHtmlString() }}</x-filament-notifications::title>
                @endif
                @if ($hasDate)
                    <x-filament-notifications::date @class(['mt-1' => $hasTitle])>{{ $date }}</x-filament-notifications::date>
                @endif
                @if ($hasBody)
                    <x-filament-notifications::body @class(['mt-1' => $hasTitle || $hasDate])>{{ str($body)->sanitizeHtml()->toHtmlString() }}</x-filament-notifications::body>
                @endif
                @if ($actions = $getActions())
                    <x-filament-notifications::actions :actions="$actions" @class(['mt-3' => $hasTitle || $hasDate || $hasBody]) />
                @endif
            </div>

            <x-filament-notifications::close-button />
        </div>
    </x-filament-notifications::notification>
@else
    <x-filament-notifications::notification
        :notification="$notification"
        :x-transition:enter-start="
            Arr::toCssClasses([
                'opacity-0 scale-95',
                ($this instanceof Notifications) && static::$verticalAlignment === VerticalAlignment::End ? 'translate-y-8' : '-translate-y-8',
            ])
        "
        x-transition:leave-end="opacity-0 scale-90"
        @class([
            'fi-no-notification gol-toast w-full transition duration-300',
            'gol-toast--'.$tone,
            'gol-toast--timed' => $timed,
        ])
        @style([
            '--gol-toast-duration: '.(int) $duration.'ms' => $timed,
        ])
    >
        <div class="gol-toast-card" role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
            <div class="gol-toast-seal" aria-hidden="true">
                <span class="gol-toast-ring"></span>
                @if ($customIcon)
                    <x-filament::icon :icon="$customIcon" class="gol-toast-icon" />
                @else
                    <svg viewBox="0 0 52 52" class="gol-toast-draw">
                        <circle cx="26" cy="26" r="23" class="gol-toast-draw-circle" />
                        @switch($tone)
                            @case('success')
                                <path d="M15 27.5l7 7 15-16" class="gol-toast-draw-mark" />
                                @break
                            @case('danger')
                                <path d="M18 18l16 16M34 18L18 34" class="gol-toast-draw-mark" />
                                @break
                            @case('warning')
                                <path d="M26 14v15" class="gol-toast-draw-mark" />
                                <circle cx="26" cy="37" r="1.6" class="gol-toast-draw-dot" />
                                @break
                            @default
                                <circle cx="26" cy="16" r="1.6" class="gol-toast-draw-dot" />
                                <path d="M26 23v15" class="gol-toast-draw-mark" />
                        @endswitch
                    </svg>
                @endif
                @if ($tone === 'success')
                    <span class="gol-toast-spark gol-toast-spark--1">♥</span>
                    <span class="gol-toast-spark gol-toast-spark--2">✦</span>
                    <span class="gol-toast-spark gol-toast-spark--3">♥</span>
                @endif
            </div>

            <div class="gol-toast-text">
                <p class="gol-toast-eyebrow">{{ $eyebrow }}</p>

                @if ($hasTitle)
                    <p class="gol-toast-title">{{ str($title)->sanitizeHtml()->toHtmlString() }}</p>
                @endif

                @if ($hasDate)
                    <p class="gol-toast-date">{{ $date }}</p>
                @endif

                @if ($hasBody)
                    <div class="gol-toast-body">{{ str($body)->sanitizeHtml()->toHtmlString() }}</div>
                @endif

                @if ($actions = $getActions())
                    <x-filament-notifications::actions :actions="$actions" class="gol-toast-actions" />
                @endif
            </div>

            <button type="button" x-on:click="close" class="gol-toast-close" aria-label="Close">
                <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
            </button>
        </div>

        @if ($timed)
            <div class="gol-toast-timer" aria-hidden="true"><span></span></div>
        @endif
    </x-filament-notifications::notification>
@endif
