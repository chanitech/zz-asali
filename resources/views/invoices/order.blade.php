@php
    $address = $order->shipping_address;
    $money = fn (int $amount) => \App\Support\Money::format($amount, $order->currency);
    $stamp = $order->isPaid()
        ? 'PAID'
        : ($order->status === \App\Enums\OrderStatus::Cancelled ? 'CANCELLED' : ($order->payment_method === \App\Enums\PaymentMethod::CashOnDelivery ? 'CASH ON DELIVERY' : 'UNPAID'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #1F1F1F; font-size: 11px; line-height: 1.5; margin: 0; }
        h1 { font-size: 26px; margin: 0; letter-spacing: 1px; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #5A5A54; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .right { text-align: right; }
        .muted { color: #5A5A54; }
        .stamp { display: inline-block; border: 2px solid #1F1F1F; padding: 3px 12px; font-weight: bold; letter-spacing: 2px; }
        .items th { background: #F7F7F5; text-align: left; padding: 8px; border-bottom: 2px solid #E8A317; font-size: 10px; text-transform: uppercase; }
        .items td { padding: 8px; border-bottom: 1px solid #E1E1DC; }
        .totals td { padding: 4px 8px; }
        .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #1F1F1F; padding-top: 8px; }
        .gap { height: 22px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>INVOICE</h1>
                <p class="muted">{{ $order->number }}<br>Date: {{ $order->placed_at?->format('j M Y') }}</p>
            </td>
            <td class="right">
                <strong style="font-size: 14px;">{{ $shop['name'] }}</strong><br>
                @if ($shop['address']){{ $shop['address'] }}<br>@endif
                @if ($shop['phone']){{ $shop['phone'] }}<br>@endif
                @if ($shop['email']){{ $shop['email'] }}@endif
            </td>
        </tr>
    </table>

    <div class="gap"></div>

    <table>
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <h2>Billed to</h2>
                <strong>{{ $order->customer_name }}</strong><br>
                {{ $order->customer_email }}<br>{{ $order->customer_phone }}
            </td>
            <td style="width: 50%; vertical-align: top;">
                <h2>Delivered to</h2>
                {{ $address['recipient_name'] }}<br>{{ $address['line1'] }}<br>
                @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                {{ $address['city'] }}, {{ $address['region'] }}
            </td>
        </tr>
    </table>

    <div class="gap"></div>

    <table class="items">
        <thead>
            <tr><th>Item</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Amount</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}<br><span class="muted">{{ $item->variant_label }} · {{ $item->sku }}</span></td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ $money($item->unit_price) }}</td>
                    <td class="right">{{ $money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="width: 50%; margin-left: 50%; margin-top: 12px;">
        <tr><td>Subtotal</td><td class="right">{{ $money($order->subtotal) }}</td></tr>
        @if ($order->discount_total > 0)
            <tr><td>Discount ({{ $order->coupon_code }})</td><td class="right">-{{ $money($order->discount_total) }}</td></tr>
        @endif
        <tr><td>Delivery ({{ $order->shipping_method_name }})</td><td class="right">{{ $order->shipping_total === 0 ? 'Free' : $money($order->shipping_total) }}</td></tr>
        @if ($order->tax_total > 0)
            <tr><td>Tax</td><td class="right">{{ $money($order->tax_total) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="right">{{ $money($order->total) }}</td></tr>
    </table>

    <div class="gap"></div>
    <p><span class="stamp">{{ $stamp }}</span></p>
    <p class="muted">Payment method: {{ $order->payment_method?->getLabel() }}@if ($order->paid_at) · Paid {{ $order->paid_at->format('j M Y') }}@endif</p>
    <p class="muted">Thank you for your order.</p>
</body>
</html>
