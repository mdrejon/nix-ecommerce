<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order {{ $purchase->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 24px; }
        .header { display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px 0; }
        .meta { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta td { padding: 4px 6px; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.items th, table.items td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        table.items th { background: #f3f4f6; }
        .text-right { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td { padding: 4px 8px; }
        .totals tr.grand td { font-weight: bold; border-top: 2px solid #1f2937; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>{{ $siteName }}</h1>
            <div>Purchase Order: <strong>{{ $purchase->number }}</strong></div>
            <div>Status: {{ $purchase->status->label() }}</div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td>
                <strong>Supplier</strong><br>
                {{ $purchase->supplier?->name }}<br>
                {{ $purchase->supplier?->company_name }}<br>
                {{ $purchase->supplier?->email }} {{ $purchase->supplier?->phone }}
            </td>
            <td>
                <strong>Destination Location</strong><br>
                {{ $purchase->location?->name }}<br>
                {{ $purchase->location?->address }}
            </td>
            <td>
                <strong>Details</strong><br>
                Purchase Date: {{ $purchase->purchase_date?->toDateString() }}<br>
                Arrival Date: {{ $purchase->arrival_date?->toDateString() ?? '-' }}<br>
                Terms: {{ $purchase->payment_terms->label() }}<br>
                Currency: {{ $purchase->currency }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Product</th>
                <th>SKU</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Received</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Tax</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $item)
                <tr>
                    <td>{{ $item->product?->name }}</td>
                    <td>{{ $item->sku ?? '-' }}</td>
                    <td class="text-right">{{ $item->qty }}</td>
                    <td class="text-right">{{ $item->received_qty }}</td>
                    <td class="text-right">{{ number_format((float) $item->unit_cost, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $item->tax, 2) }}</td>
                    <td class="text-right">{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">{{ number_format((float) $purchase->subtotal, 2) }} {{ $purchase->currency }}</td>
        </tr>
        <tr>
            <td>Tax Total</td>
            <td class="text-right">{{ number_format((float) $purchase->tax_total, 2) }} {{ $purchase->currency }}</td>
        </tr>
        <tr>
            <td>Shipping</td>
            <td class="text-right">{{ number_format((float) $purchase->shipping_amount, 2) }} {{ $purchase->currency }}</td>
        </tr>
        <tr class="grand">
            <td>Grand Total</td>
            <td class="text-right">{{ number_format((float) $purchase->grand_total, 2) }} {{ $purchase->currency }}</td>
        </tr>
    </table>

    @if ($purchase->note)
        <p style="margin-top: 20px;"><strong>Note:</strong> {{ $purchase->note }}</p>
    @endif
</body>
</html>
