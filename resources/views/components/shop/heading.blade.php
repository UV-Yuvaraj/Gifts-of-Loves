@props(['eyebrow' => null, 'title', 'link' => null, 'linkText' => 'See all'])
<div {{ $attributes->merge(['class' => 'mb-8 flex items-end justify-between gap-6']) }}>
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="title mt-2">{!! $title !!}</h2>
    </div>
    @if ($link)
        <a href="{{ $link }}" class="group hidden shrink-0 items-center gap-1.5 text-sm font-semibold text-plum-900 hover:text-rose-600 sm:inline-flex">
            {{ $linkText }} <x-heroicon-m-arrow-right class="h-4 w-4 transition group-hover:translate-x-1" />
        </a>
    @endif
</div>
