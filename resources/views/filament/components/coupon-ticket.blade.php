@php
    use App\Enums\CouponType;

    $value = (float) $value;
    $headline = match ($type) {
        CouponType::Percent => ($value ? rtrim(rtrim(number_format($value, 2), '0'), '.') : '—').'% OFF',
        CouponType::Fixed => ($value ? inr($value, false) : '₹—').' OFF',
        CouponType::FreeShipping => 'FREE SHIPPING',
        default => 'SPECIAL OFFER',
    };
    $lines = array_filter([
        $type === CouponType::Percent && $max ? 'Up to '.inr($max, false) : null,
        $min ? 'On orders above '.inr($min, false) : null,
        $ends ? 'Valid till '.\Illuminate\Support\Carbon::parse($ends)->format('j M Y') : null,
    ]);
@endphp

<div class="relative overflow-hidden rounded-2xl text-white shadow-xl shadow-rose-900/20"
     style="background: radial-gradient(240px 140px at 100% 0%, rgba(253,230,176,.45), transparent 60%), linear-gradient(130deg, #4c0519, #9f1239 55%, #e11d48);">
    {{-- ticket notches --}}
    <span class="absolute -left-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full bg-white dark:bg-gray-900"></span>
    <span class="absolute -right-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full bg-white dark:bg-gray-900"></span>

    <div class="px-6 pb-4 pt-5">
        <p class="text-[0.65rem] font-bold uppercase tracking-[0.3em] text-amber-200/80">Gifts of Loves</p>
        <p class="gol-display mt-1 text-3xl font-semibold leading-tight">{{ $headline }}</p>
        @foreach ($lines as $line)
            <p class="mt-0.5 text-xs text-white/75">{{ $line }}</p>
        @endforeach
    </div>

    <div class="mx-5 border-t-2 border-dashed border-white/25"></div>

    <div class="flex items-center justify-between px-6 py-4">
        <span class="text-[0.65rem] uppercase tracking-[0.2em] text-white/60">Use code</span>
        <span class="rounded-lg bg-white/15 px-3 py-1.5 font-mono text-base font-bold tracking-[0.18em] ring-1 ring-white/30">{{ $code }}</span>
    </div>
</div>
<p class="mt-3 text-center text-[0.7rem] text-gray-400">This is how the offer reads to customers</p>
