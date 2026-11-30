<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoiceNumber }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        .header { width: 100%; margin-bottom: 24px; border-bottom: 1px solid #ddd; padding-bottom: 12px; }
        .title { font-size: 20px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background-color: #f5f5f5; }
        .text-right { text-align: right; }
        .totals { margin-top: 16px; width: 45%; margin-left: auto; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $siteName }} — {{ $invoiceSettings['header']['invoice_label'] ?? 'INVOICE' }}</div>
        <div>Invoice #: <strong>{{ $invoiceNumber }}</strong></div>
        <div>Order #: {{ $order->number }} · Date: {{ optional($order->placed_at ?? $order->created_at)->format('Y-m-d') }}</div>
        <div>Payment Status: {{ strtoupper($order->payment_status?->value ?? (string) $order->payment_status) }}</div>
    </div>

    <div>
        <strong>Customer:</strong> {{ $order->customer_name }}
        @if($order->customer_email) · {{ $order->customer_email }} @endif
        @if($order->customer_phone) · {{ $order->customer_phone }} @endif
    </div>

    @foreach($subOrders as $sub)
        <h4>Sub-Order {{ $sub->number }} ({{ $sub->vendor?->name ?? 'In-House' }})</h4>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Tax</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sub->items as $item)
                    <tr>
                        <td>
                            {{ $item->product_name }}
                            @if($item->variation_label)<br><small>{{ $item->variation_label }}</small>@endif
                        </td>
                        <td class="text-right">{{ $item->qty }}</td>
                        <td class="text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $item->discount, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $item->tax, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $item->total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <table class="totals">
        <tr><th>Subtotal</th><td class="text-right">{{ number_format((float) ($scopedSubOrder?->subtotal ?? $order->subtotal), 2) }}</td></tr>
        <tr><th>Discount</th><td class="text-right">-{{ number_format((float) ($scopedSubOrder?->discount_total ?? $order->discount_total), 2) }}</td></tr>
        <tr><th>Shipping</th><td class="text-right">{{ number_format((float) ($scopedSubOrder?->shipping_total ?? $order->shipping_total), 2) }}</td></tr>
        <tr><th>Tax</th><td class="text-right">{{ number_format((float) ($scopedSubOrder?->tax_total ?? $order->tax_total), 2) }}</td></tr>
        <tr><th>Grand Total</th><td class="text-right"><strong>{{ $order->currency }} {{ number_format((float) ($scopedSubOrder?->grand_total ?? $order->grand_total), 2) }}</strong></td></tr>
    </table>
</body>
</html>
