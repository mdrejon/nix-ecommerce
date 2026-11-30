<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>POS Receipt {{ $order->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; margin: 16px; color: #111; }
        h2 { margin: 0 0 4px 0; font-size: 16px; text-align: center; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 4px 2px; border-bottom: 1px dashed #ccc; text-align: left; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h2>{{ $siteName }}</h2>
    <div class="center">Receipt #{{ $order->number }}</div>
    <div class="center">{{ $order->placed_at?->format('Y-m-d H:i') }}</div>
    <hr>
    <div>Customer: {{ $order->customer_name }}</div>
    <div>Payment: {{ strtoupper((string) $order->payment_method) }} ({{ $order->payment_status->label() }})</div>
    <table>
        <thead>
            <tr><th>Item</th><th class="right">Qty</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">{{ $item->qty }}</td>
                    <td class="right">{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table>
        <tr><td>Subtotal</td><td class="right">{{ number_format((float) $order->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="right">-{{ number_format((float) $order->discount_total, 2) }}</td></tr>
        <tr><td>Tax</td><td class="right">{{ number_format((float) $order->tax_total, 2) }}</td></tr>
        <tr><td><strong>Grand Total</strong></td><td class="right"><strong>{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</strong></td></tr>
    </table>
</body>
</html>
