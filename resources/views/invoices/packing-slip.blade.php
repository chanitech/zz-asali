@php
    $address = $order->shipping_address;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Packing slip {{ $order->number }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #1F1F1F; font-size: 12px; line-height: 1.5; margin: 0; }
        h1 { font-size: 24px; margin: 0 0 4px; letter-spacing: 1px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #5A5A54; margin: 0 0 4px; }
        .muted { color: #5A5A54; }
        table { width: 100%; border-collapse: collapse; }
        .items th { background: #F7F7F5; text-align: left; padding: 8px; border-bottom: 2px solid #E8A317; font-size: 10px; text-transform: uppercase; }
        .items td { padding: 10px 8px; border-bottom: 1px solid #E1E1DC; font-size: 13px; }
        .qty { text-align: center; font-weight: bold; font-size: 16px; width: 60px; }
        .box { border: 1px solid #E1E1DC; border-radius: 6px; padding: 14px 16px; }
        .gap { height: 20px; }
    </style>
</head>
<body>
    <h1>PACKING SLIP</h1>
    <p class="muted">{{ $shop['name'] }}</p>

    <div class="gap"></div>

    <table>
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="box">
                    <h2>Order</h2>
                    <strong style="font-size: 16px;">{{ $order->number }}</strong><br>
                    <span class="muted">Placed {{ $order->placed_at?->format('j M Y') }}</span><br>
                    <span class="muted">{{ $order->shipping_method_name }}</span>
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="box">
                    <h2>Deliver to</h2>
                    <strong>{{ $address['recipient_name'] }}</strong><br>
                    {{ $address['line1'] }}<br>
                    @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                    {{ $address['city'] }}, {{ $address['region'] }}<br>
                    <strong>{{ $address['phone'] }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <div class="gap"></div>

    <table class="items">
        <thead>
            <tr><th>Item</th><th>SKU</th><th class="qty">Qty</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}<br><span class="muted">{{ $item->variant_label }}</span></td>
                    <td class="muted">{{ $item->sku }}</td>
                    <td class="qty">{{ $item->quantity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($order->notes)
        <div class="gap"></div>
        <div class="box"><h2>Order notes</h2>{{ $order->notes }}</div>
    @endif
</body>
</html>
