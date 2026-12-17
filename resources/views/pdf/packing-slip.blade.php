<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Packing slip {{ $order->order_number }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 12px; color: #2a0d22; padding: 24px 28px; }
        h1 { font-size: 20px; margin: 0; color: #9f1239; }
        .muted { color: #78716c; }
        .box { border: 2px dashed #fda4af; border-radius: 8px; padding: 14px 16px; margin-top: 16px; }
        .to { font-size: 15px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #78716c; border-bottom: 2px solid #fecdd3; padding: 6px; }
        td { padding: 9px 6px; border-bottom: 1px solid #f5f5f4; vertical-align: top; }
        .check { width: 14px; height: 14px; border: 1.5px solid #9f1239; display: inline-block; }
        .p { font-size: 10px; color: #9f1239; }
    </style>
</head>
<body>
    <table style="margin:0"><tr>
        <td style="border:0;padding:0">@if ($store['logo'])<img src="{{ $store['logo'] }}" alt="" style="max-height:46px;max-width:160px;margin-bottom:4px;display:block">@endif<h1>{{ $store['name'] }}</h1><span class="muted">Packing slip</span></td>
        <td style="border:0;padding:0;text-align:right"><b style="font-size:16px">{{ $order->order_number }}</b><br><span class="muted">{{ $order->placed_at?->format('d M Y') }}</span></td>
    </tr></table>

    <div class="box">
        <span class="muted" style="font-size:9px;letter-spacing:1px">SHIP TO</span>
        <div class="to">
            <b>{{ $order->shipping_address['name'] ?? $order->customer_name }}</b><br>
            {{ $order->shipping_address_line }}<br>
            Phone: {{ $order->customer_phone }}
        </div>
    </div>

    <table>
        <thead><tr><th style="width:24px"></th><th>Item & personalization</th><th style="text-align:right">Qty</th></tr></thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td><span class="check"></span></td>
                <td>
                    <b>{{ $item->product_name }}</b>@if ($item->variant_label) · {{ $item->variant_label }}@endif
                    @if ($item->sku)<span class="muted"> ({{ $item->sku }})</span>@endif
                    @foreach ($item->personalizations as $p)
                        <br><span class="p">{{ $p->field_label }}:
                            {{ $p->type === \App\Enums\FieldType::Photo ? count($p->file_paths ?? []).' photo(s)' : $p->value_text }}</span>
                    @endforeach
                </td>
                <td style="text-align:right;font-size:15px"><b>{{ $item->qty }}</b></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @if ($order->customer_note)
        <div class="box"><span class="muted" style="font-size:9px;letter-spacing:1px">NOTE FROM CUSTOMER</span><br>{{ $order->customer_note }}</div>
    @endif

    <p class="muted" style="margin-top:24px;text-align:center">Packed with love ♥ · {{ $store['name'] }}</p>
</body>
</html>
