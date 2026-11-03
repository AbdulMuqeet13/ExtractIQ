@php
    $symbol = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'][$values['currency']] ?? '';
    $money = fn ($amount) => $symbol.number_format((float) $amount, 2);
    $format = fn ($date) => \Carbon\CarbonImmutable::parse($date)->format($values['currency'] === 'USD' ? 'm/d/Y' : 'd.m.Y');
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 36px 42px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; }
    .muted { color: #6b7280; }
    h1 { font-size: 26px; letter-spacing: 3px; margin: 0; color: {{ $render['accent'] ?? '#0f766e' }}; }
    .supplier { font-size: 15px; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; }
    .meta td { padding: 2px 0; }
    .items th { background: #f3f4f6; text-align: left; padding: 7px 8px; font-size: 9.5px; text-transform: uppercase; color: #4b5563; }
    .items td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; }
    .num { text-align: right; }
    .totals td { padding: 4px 8px; }
    .grand td { font-size: 13px; font-weight: bold; border-top: 2px solid #1f2937; padding-top: 8px; }
    .smudge { color: #c7cbd1; background: #e5e7eb; letter-spacing: 1px; }
    .handwritten { font-family: DejaVu Serif, serif; font-style: italic; color: #1d4ed8; font-size: 12px; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 9px; color: #9ca3af; text-align: center; }
</style>
</head>
<body>
<table>
    <tr>
        <td style="width: 60%; vertical-align: top;">
            <div class="supplier">{{ $values['supplier_name'] }}</div>
            <div class="muted">{{ $values['supplier_address'] }}</div>
        </td>
        <td style="text-align: right; vertical-align: top;">
            <h1>INVOICE</h1>
        </td>
    </tr>
</table>

<table style="margin-top: 26px;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            <div class="muted" style="text-transform: uppercase; font-size: 9px;">Bill to</div>
            <strong>{{ \App\Services\Demo\SampleDocuments::BUYER }}</strong><br>
            <span class="muted">{{ \App\Services\Demo\SampleDocuments::BUYER_ADDRESS }}</span>
        </td>
        <td style="vertical-align: top;">
            <table class="meta">
                <tr><td class="muted">Invoice No.</td><td class="num">
                    @if ($render['smudged_number'] ?? false)
                        <span class="smudge">▒▒▒-4▒71</span>
                    @else
                        <strong>{{ $values['invoice_number'] }}</strong>
                    @endif
                </td></tr>
                <tr><td class="muted">Invoice date</td><td class="num">{{ $format($values['invoice_date']) }}</td></tr>
                @unless ($render['hide_due_date'] ?? false)
                    <tr><td class="muted">Due date</td><td class="num">{{ $format($values['due_date']) }}</td></tr>
                @endunless
                <tr><td class="muted">Terms</td><td class="num">{{ $render['terms'] ?? 'Net 30' }}</td></tr>
                @if ($values['purchase_order_number'])
                    <tr><td class="muted">Your PO</td><td class="num">
                        @if ($render['handwritten_po'] ?? false)
                            <span class="handwritten">PO 4519</span>
                        @else
                            {{ $values['purchase_order_number'] }}
                        @endif
                    </td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

<table class="items" style="margin-top: 26px;">
    <thead>
        <tr><th>Description</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr>
    </thead>
    <tbody>
        @foreach ($values['line_items'] as $item)
            <tr>
                <td>{{ $item['description'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item['quantity'], 2), '0'), '.') }}</td>
                <td class="num">{{ $money($item['unit_price']) }}</td>
                <td class="num">{{ $money($item['amount']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals" style="margin-top: 14px; width: 45%; margin-left: 55%;">
    <tr><td class="muted">Subtotal</td><td class="num">{{ $money($values['subtotal']) }}</td></tr>
    <tr><td class="muted">{{ $render['tax_label'] ?? 'Tax' }}</td><td class="num">{{ $money($values['tax']) }}</td></tr>
    <tr class="grand"><td>TOTAL DUE</td><td class="num">{{ $money($values['total']) }} {{ $values['currency'] }}</td></tr>
</table>

<p class="muted" style="margin-top: 40px;">Thank you for your business. Please reference the invoice number with your payment.</p>
<div class="footer">{{ $values['supplier_name'] }} · Fictional company created for the ExtractIQ demo</div>
</body>
</html>
