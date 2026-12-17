@props(['rating' => 0, 'size' => 'h-4 w-4'])
@php $rating = (float) $rating; @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} aria-label="{{ number_format($rating, 1) }} out of 5">
    @for ($i = 1; $i <= 5; $i++)
        @php $fill = max(0, min(1, $rating - ($i - 1))); @endphp
        <span class="relative {{ $size }}">
            <x-heroicon-s-star class="absolute inset-0 {{ $size }} text-plum-900/15" />
            <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill * 100 }}%">
                <x-heroicon-s-star class="{{ $size }} text-gold-500" />
            </span>
        </span>
    @endfor
</span>
