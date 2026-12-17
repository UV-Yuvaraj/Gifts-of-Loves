<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 11px; color: #2a0d22; margin: 0; }
        .band { background: #9f1239; color: #fff; padding: 22px 28px; }
        .band h1 { margin: 0; font-size: 22px; letter-spacing: -0.5px; }
        .band p { margin: 3px 0 0; font-size: 10px; color: #fecdd3; }
        .wrap { padding: 22px 28px; }
        .muted { color: #78716c; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { vertical-align: top; padding: 0; }
        .items { margin-top: 18px; }
        .items th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #78716c; border-bottom: 2px solid #fecdd3; padding: 7px 6px; }
        .items td { padding: 8px 6px; border-bottom: 1px solid #f5f5f4; vertical-align: top; }
        .r { text-align: right; }
        .totals { width: 45%; margin-left: 55%; margin-top: 12px; }
        .totals td { padding: 4px 6px; }
        .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #9f1239; padding-top: 8px; color: #9f1239; }
        .note { margin-top: 26px; padding: 12px 14px; background: #fff1f2; border-radius: 6px; color: #9f1239; }
        .p { font-size: 9px; color: #78716c; }
    </style>
</head>
<body>
<div class="band">
    <table><tr>
        <td>@if ($store['logo'])<img src="{{ $store['logo'] }}" alt="" style="max-height:46px;max-width:160px;margin-bottom:4px;display:block">@endif<h1>{{ $store['name'] }}</h1><p>{{ $store['tagline'] }}</p></td>
        <td class="r"><h1 style="font-size:16px">TAX INVOICE</h1><p>{{ $invoice->invoice_number }} · {{ $invoice->issued_at->format('d M Y') }}</p></td>
    </tr></table>
</div>

<div class="wrap">
    <table class="meta"><tr>
        <td style="width:50%">
            <b>From</b><br>
            {{ $store['name'] }}<br>
            @if ($store['address']){!! nl2br(e($store['address'])) !!}<br>@endif
            @if ($store['gst'])GSTIN: {{ $store['gst'] }}<br>@endif
            <span class="muted">{{ $store['email'] }} {{ $store['phone'] ? '· '.$store['phone'] : '' }}</span>
        </td>
        <td style="width:50%">
            <b>Bill / ship to</b><br>
            @php $a = $order->billing_address ?: $order->shipping_address; @endphp
            {{ $a['name'] ?? $order->customer_name }}<br>
            {{ $order->shipping_address_line }}<br>
            <span class="muted">{{ $a['phone'] ?? '' }}</span><br>
            <span class="muted">Order {{ $order->order_number }} · {{ $order->placed_at?->format('d M Y') }}</span>
        </td>
    </tr></table>

    <table class="items">
        <thead><tr><th>#</th><th>Item</th><th class="r">Rate</th><th class="r">Qty</th><th class="r">GST</th><th class="r">Amount</th></tr></thead>
        <tbody>
        @foreach ($order->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <b>{{ $item->product_name }}</b>
                    @if ($item->variant_label)<br><span class="muted">{{ $item->variant_label }}</span>@endif
                    @foreach ($item->personalizations->where('value_text', '!=', null) as $p)
                        <br><span class="p">{{ $p->field_label }}: {{ $p->value_text }}</span>
                    @endforeach
                </td>
                <td class="r">{{ inr($item->unit_price) }}</td>
                <td class="r">{{ $item->qty }}</td>
                <td class="r">{{ rtrim(rtrim((string) $item->tax_rate, '0'), '.') }}%</td>
                <td class="r">{{ inr($item->line_total) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="r">{{ inr($order->subtotal) }}</td></tr>
        @if ((float) $order->discount_total > 0)<tr><td class="muted">Discounts</td><td class="r">− {{ inr($order->discount_total) }}</td></tr>@endif
        @if ((float) $order->coupon_discount > 0)<tr><td class="muted">Coupon {{ $order->coupon_code }}</td><td class="r">− {{ inr($order->coupon_discount) }}</td></tr>@endif
        <tr><td class="muted">Shipping</td><td class="r">{{ (float) $order->shipping_total > 0 ? inr($order->shipping_total) : 'Free' }}</td></tr>
        @if ((float) $order->tax_total > 0)
            <tr><td class="muted">GST {{ $store['gst_inclusive'] ? '(included)' : '' }}</td><td class="r">{{ inr($order->tax_total) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="r">{{ inr($order->grand_total) }}</td></tr>
    </table>

    <div class="note">{{ $store['footer'] }}</div>
    <p class="p" style="margin-top:10px">This is a computer-generated invoice and does not need a signature.</p>
</div>
</body>
</html>
