@props(['store'])
<a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="{{ $store['name'] }}, home">
    @if ($store['logo'])
        <img src="{{ $store['logo'] }}" alt="{{ $store['name'] }}" class="h-10 w-auto sm:h-12">
    @else
        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-gradient-to-br from-rose-500 to-plum-700 text-white shadow-glow transition group-hover:rotate-[-6deg] sm:h-11 sm:w-11">
            <x-heroicon-s-gift class="h-5 w-5 sm:h-6 sm:w-6" />
        </span>
        <span class="leading-none">
            @php [$first, $rest] = array_pad(explode(' of ', $store['name'], 2), 2, null); @endphp
            <span class="block font-display text-lg font-semibold tracking-tight text-plum-950 sm:text-xl">
                @if ($rest !== null)
                    {{ $first }} <em class="font-medium text-rose-600">of</em> {{ $rest }}
                @else
                    {{ $store['name'] }}
                @endif
            </span>
            <span class="hidden text-[0.6rem] font-bold uppercase tracking-[0.28em] text-gold-600 sm:block">Handmade gifts</span>
        </span>
    @endif
</a>
