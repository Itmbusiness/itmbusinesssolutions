<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document->number }} · ITM Business Solutions</title>
    <style>
        @page { size: A4 portrait; margin: 15mm 14mm; }
        body { margin: 0; color: #172d40; font-family: DejaVu Sans, sans-serif; font-size: 9pt; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 3px solid #247ba0; padding-bottom: 5mm; }
        .header td { vertical-align: top; }
        .brand { font-size: 17pt; font-weight: bold; letter-spacing: -.5pt; }
        .tagline, .issuer, .muted { color: #536c7d; font-size: 8pt; }
        .issuer { text-align: right; line-height: 1.65; }
        h1 { margin: 5mm 0 0; font-size: 25pt; text-transform: uppercase; letter-spacing: -1pt; }
        .number { margin: 0 0 5mm; color: #247ba0; font-size: 10pt; font-weight: bold; }
        .party { margin-bottom: 5mm; }
        .party td { width: 50%; vertical-align: top; padding-right: 7mm; }
        .label { margin: 0 0 2mm; color: #536c7d; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: .7pt; }
        .party-name { font-size: 11pt; font-weight: bold; }
        .detail { margin-bottom: 2mm; }
        .detail span { display: inline-block; min-width: 24mm; color: #536c7d; }
        .summary { margin: 0 0 4mm; font-size: 11pt; font-weight: bold; }
        .items th { padding: 3mm 2mm; background: #eaf3f6; color: #183b54; text-align: left; text-transform: uppercase; font-size: 7pt; }
        .items td { padding: 3mm 2mm; border-bottom: 1px solid #dae5ea; vertical-align: top; }
        .items tr { page-break-inside: avoid; }
        .num { text-align: right !important; white-space: nowrap; }
        .totals { width: 78mm; margin: 4mm 0 0 auto; border-top: 2px solid #247ba0; }
        .totals td { padding: 2mm 0; }
        .totals .primary { font-size: 12pt; font-weight: bold; }
        .notes { margin-top: 5mm; padding: 4mm; border: 1px solid #dae5ea; line-height: 1.6; page-break-inside: avoid; }
        .notes strong { display: block; margin-bottom: 1mm; }
        .footer { margin-top: 5mm; padding-top: 3mm; border-top: 1px solid #dae5ea; color: #536c7d; font-size: 7.5pt; }
        .executive .header { margin: -15mm -14mm 0; padding: 15mm 14mm 5mm; background: #102e3e; color: white; border-bottom: 5px solid #d9ad54; }
        .executive .header .tagline, .executive .header .issuer { color: #d4e7ec; }
        .executive .items th { background: #143c4c; color: white; }
        .executive .items tbody tr:nth-child(even) { background: #f0f5f6; }
        .executive .totals { background: #102e3e; color: white; border-top: 4px solid #d9ad54; padding: 2mm 4mm; }
        .executive .notes { border-left: 4px solid #d9ad54; }
        .editorial { color: #20262c; }
        .editorial .header { border-bottom: 1px solid #20262c; }
        .editorial .number { color: #20262c; }
        .editorial h1 { letter-spacing: 1.5pt; }
        .editorial .items th, .editorial .totals { background: #20262c; color: white; }
        .editorial .items tbody tr:nth-child(even) { background: #eceef0; }
        .editorial .totals { border: 0; padding: 2mm 4mm; }
        .editorial .notes { border: 0; border-left: 3px solid #20262c; }
    </style>
</head>
<body class="{{ $layout }}">
    <table class="header"><tr>
        <td><div class="brand">ITM Business Solutions</div><div class="tagline">Business formation · Compliance · Advisory</div></td>
        <td class="issuer">
            @if ($document->issuer_snapshot['address']) {{ $document->issuer_snapshot['address'] }}<br> @endif
            @if ($document->issuer_snapshot['email']) {{ $document->issuer_snapshot['email'] }}<br> @endif
            @if ($document->issuer_snapshot['phone']) {{ $document->issuer_snapshot['phone'] }}<br> @endif
            @if ($document->issuer_snapshot['registration_number']) Company reg: {{ $document->issuer_snapshot['registration_number'] }}<br> @endif
            @if ($document->issuer_snapshot['tax_number']) Tax ID: {{ $document->issuer_snapshot['tax_number'] }} @endif
        </td>
    </tr></table>
    <h1>{{ $document->type }}</h1>
    <p class="number">{{ $document->number }}</p>
    <table class="party"><tr>
        <td>
            <p class="label">{{ $document->type === 'receipt' ? 'Received from' : 'Prepared for' }}</p>
            <div class="party-name">{{ $document->customer_snapshot['organisation_name'] ?: $document->customer_snapshot['name'] }}</div>
            @if ($document->customer_snapshot['organisation_name']) {{ $document->customer_snapshot['name'] }}<br> @endif
            @if ($document->customer_snapshot['billing_address']) {!! nl2br(e($document->customer_snapshot['billing_address'])) !!}<br> @endif
            @if ($document->customer_snapshot['email']) {{ $document->customer_snapshot['email'] }}<br> @endif
            @if ($document->customer_snapshot['phone']) {{ $document->customer_snapshot['phone'] }} @endif
        </td>
        <td>
            <p class="label">Document details</p>
            <div class="detail"><span>{{ $document->type === 'receipt' ? 'Paid on' : 'Issue date' }}</span>{{ $document->issued_on->format('j F Y') }}</div>
            @if ($document->due_on)<div class="detail"><span>{{ $document->type === 'quotation' ? 'Valid until' : 'Due date' }}</span>{{ $document->due_on->format('j F Y') }}</div>@endif
            @if ($document->invoice)<div class="detail"><span>Invoice</span>{{ $document->invoice->number }}</div>@endif
            @if ($document->payment_method)<div class="detail"><span>Method</span>{{ $document->payment_method }}</div>@endif
            @if ($document->payment_reference)<div class="detail"><span>Reference</span>{{ $document->payment_reference }}</div>@endif
        </td>
    </tr></table>
    <p class="summary">{{ $document->title }}</p>
    @if ($document->type === 'receipt')
        <table class="items"><thead><tr><th>Payment received for</th><th class="num">Amount (USD)</th></tr></thead><tbody>
            <tr><td>{{ $document->invoice?->title }} · {{ $document->invoice?->number }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($document->total_cents) }}</td></tr>
        </tbody></table>
    @else
        <table class="items"><thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Unit (USD)</th><th class="num">Amount (USD)</th></tr></thead><tbody>
            @foreach ($document->items as $item)<tr><td>{{ $item['description'] }}</td><td class="num">{{ $item['quantity'] }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($item['unit_cents']) }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($item['total_cents']) }}</td></tr>@endforeach
        </tbody></table>
    @endif
    <table class="totals">
        <tr class="primary"><td>{{ $document->type === 'receipt' ? 'Amount received' : 'Total (USD)' }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($document->total_cents) }}</td></tr>
        @if ($document->type === 'invoice')
            <tr><td>Payments recorded</td><td class="num">{{ \App\Models\BusinessDocument::usd($document->total_cents - $balanceCents) }}</td></tr>
            <tr><td>Balance due</td><td class="num">{{ \App\Models\BusinessDocument::usd($balanceCents) }}</td></tr>
        @endif
    </table>
    @if ($document->notes || ($document->type === 'invoice' && $document->issuer_snapshot['bank_details']))
        <div class="notes">
            @if ($document->notes)<strong>{{ $document->type === 'receipt' ? 'Payment note' : 'Scope and terms' }}</strong>{!! nl2br(e($document->notes)) !!}@endif
            @if ($document->type === 'invoice' && $document->issuer_snapshot['bank_details'])<br><strong>Payment details</strong>{!! nl2br(e($document->issuer_snapshot['bank_details'])) !!}@endif
        </div>
    @endif
    <div class="footer">ITM Business Solutions · {{ $document->number }}<br>Only the listed line items are included. Refer to the written scope and terms for any additional charges.</div>
</body>
</html>
