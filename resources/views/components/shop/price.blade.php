@props(['offer', 'size' => 'base'])
@php
    $sizes = ['base' => ['text-lg', 'text-sm'], 'lg' => ['text-3xl sm:text-4xl', 'text-lg']][$size] ?? ['text-lg', 'text-sm'];
    $was = $offer->was();
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-baseline gap-x-2 gap-y-1']) }}>
    <span class="font-display {{ $sizes[0] }} font-semibold text-plum-950">{{ inr($offer->final, fmod($offer->final, 1) != 0) }}</span>
    @if ($was)
        <span class="{{ $sizes[1] }} text-plum-900/40 line-through">{{ inr($was, false) }}</span>
        <span class="{{ $sizes[1] }} font-bold text-emerald-600">{{ $offer->percentOff() }}% off</span>
    @endif
</div>
