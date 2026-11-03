@php
    $money = fn ($amount) => '$'.number_format((float) $amount, 2);
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18px 16px; }
    body { font-family: DejaVu Sans Mono, monospace; font-size: 9.5px; color: #111827; }
    .center { text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 2px 0; }
    .num { text-align: right; }
    .rule { border-top: 1px dashed #6b7280; margin: 8px 0; }
    .faded { color: {{ ($render['faded_total'] ?? false) ? '#9ca3af' : '#111827' }}; }
</style>
</head>
<body>
<div class="center"><strong style="font-size: 12px;">{{ strtoupper($values['merchant_name']) }}</strong><br>{{ $values['merchant_address'] }}</div>
<div class="rule"></div>
<table>
    <tr><td>Receipt #{{ $values['receipt_number'] }}</td><td class="num">{{ \Carbon\CarbonImmutable::parse($values['purchase_date'])->format('m/d/Y') }} 10:42</td></tr>
</table>
<div class="rule"></div>
<table>
    @foreach ($values['line_items'] as $item)
        <tr><td>{{ $item['quantity'] }} x {{ $item['description'] }}</td><td class="num">{{ $money($item['amount']) }}</td></tr>
    @endforeach
</table>
<div class="rule"></div>
<table>
    <tr><td>Subtotal</td><td class="num">{{ $money($values['subtotal']) }}</td></tr>
    <tr><td>Tax</td><td class="num">{{ $money($values['tax']) }}</td></tr>
    <tr class="faded"><td><strong>TOTAL</strong></td><td class="num"><strong>{{ $money($values['total']) }}</strong></td></tr>
</table>
<div class="rule"></div>
<div>{{ $values['payment_method'] }}<br>APPROVED</div>
<div class="rule"></div>
<div class="center">Thank you! Fictional merchant for the ExtractIQ demo.</div>
</body>
</html>
