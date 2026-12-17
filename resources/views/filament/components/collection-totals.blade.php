@php
    $savedVsSelling = max(0, $selling - $final);
    $savedVsMrp = max(0, $mrp - $final);
    $pctVsMrp = $mrp > 0 ? round($savedVsMrp / $mrp * 100) : 0;
@endphp

<div class="gol-price-totals">
    <div>
        <span>{{ $count }} {{ str('gift')->plural($count) }} · MRP total</span>
        <b><s>{{ inr($mrp) }}</s></b>
    </div>
    <div>
        <span>Selling price total</span>
        <b>{{ inr($selling) }}</b>
    </div>
    <div class="is-final">
        <span>Collection price total</span>
        <b>{{ inr($final) }}</b>
    </div>
    <div class="is-save">
        <span>Customer saves</span>
        <b>{{ inr($savedVsMrp) }}{{ $pctVsMrp ? ' · '.$pctVsMrp.'%' : '' }}</b>
        @if ($savedVsSelling > 0)
            <small>{{ inr($savedVsSelling) }} of it from this collection</small>
        @endif
    </div>
</div>
<p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
    Prices are rounded to the rupee. Totals are for one of each gift. A coupon linked to this collection comes off on top.
</p>
