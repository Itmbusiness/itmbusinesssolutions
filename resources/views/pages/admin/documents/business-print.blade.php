<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $document->number }} · ITM Business Solutions</title>
    <style>
        :root { color-scheme: light; font-family: Arial, Helvetica, sans-serif; color: #10243d; background: #e9eef2; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        .toolbar { max-width: 210mm; margin: 20px auto; display: flex; justify-content: space-between; align-items: center; gap: 12px; font-size: 14px; }
        .toolbar a { color: #176f91; }
        button { border: 0; background: #247ba0; color: white; border-radius: 8px; padding: 12px 18px; font: inherit; cursor: pointer; }
        .sheet { width: 210mm; min-height: 297mm; margin: 0 auto 28px; padding: 17mm; background: white; box-shadow: 0 14px 38px #10243d20; display: flex; flex-direction: column; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 22px; border-bottom: 3px solid #247ba0; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 42px; height: 42px; border-radius: 9px; }
        .brand strong { display: block; font-size: 18px; letter-spacing: -.02em; }
        .brand small { color: #537086; font-size: 11px; }
        .issuer { text-align: right; color: #537086; font-size: 11px; line-height: 1.5; max-width: 74mm; }
        h1 { margin: 28px 0 4px; font-size: 30px; letter-spacing: -.04em; text-transform: uppercase; }
        .number { margin: 0; color: #247ba0; font-weight: 700; letter-spacing: .05em; font-size: 13px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 30px 0; }
        .label { margin: 0 0 7px; color: #55758b; font-size: 10px; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
        .address { line-height: 1.55; font-size: 13px; white-space: pre-line; }
        .address strong { font-size: 15px; }
        .detail { margin-bottom: 6px; font-size: 12px; }
        .detail span { color: #55758b; display: inline-block; min-width: 82px; }
        .summary { margin: 0 0 16px; font-size: 15px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { background: #eaf3f6; color: #183b54; padding: 11px 9px; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .07em; }
        td { padding: 12px 9px; border-bottom: 1px solid #dce7ed; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals { display: flex; justify-content: flex-end; margin-top: 18px; }
        .total-box { min-width: 74mm; border-top: 2px solid #247ba0; padding-top: 12px; }
        .total-row { display: flex; justify-content: space-between; gap: 30px; margin-bottom: 8px; font-size: 12px; }
        .total-row.primary { font-size: 18px; font-weight: 700; }
        .notes { margin-top: 30px; border: 1px solid #dce7ed; border-radius: 9px; padding: 16px; font-size: 12px; line-height: 1.55; white-space: pre-line; }
        .foot { margin-top: auto; padding-top: 30px; border-top: 1px solid #dce7ed; color: #55758b; font-size: 10px; line-height: 1.5; }
        @page { size: A4; margin: 0; }
        @media print { :root { background: white; } .toolbar { display: none; } .sheet { width: 210mm; min-height: 297mm; margin: 0; box-shadow: none; break-after: page; } body { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
        @media screen and (max-width: 800px) { .toolbar { margin: 12px; } .sheet { width: 100%; min-height: 0; padding: 24px; } .top, .meta { gap: 12px; } }
    </style>
</head>
<body>
    <div class="toolbar"><a href="{{ $backUrl ?? route('admin.customers.show', $document->customer) }}">&larr; Back to record</a><button type="button" onclick="window.print()">Print or save A4 PDF</button></div>
    <main class="sheet">
        <header class="top">
            <div class="brand"><img src="{{ asset('images/itm-logo.webp') }}" alt=""><div><strong>ITM Business Solutions</strong><small>Business formation · Compliance · Advisory</small></div></div>
            <div class="issuer">
                @if ($document->issuer_snapshot['address'])<div>{{ $document->issuer_snapshot['address'] }}</div>@endif
                @if ($document->issuer_snapshot['email'])<div>{{ $document->issuer_snapshot['email'] }}</div>@endif
                @if ($document->issuer_snapshot['phone'])<div>{{ $document->issuer_snapshot['phone'] }}</div>@endif
                @if ($document->issuer_snapshot['registration_number'])<div>Company reg: {{ $document->issuer_snapshot['registration_number'] }}</div>@endif
                @if ($document->issuer_snapshot['tax_number'])<div>Tax ID: {{ $document->issuer_snapshot['tax_number'] }}</div>@endif
            </div>
        </header>
        <h1>{{ $document->type }}</h1>
        <p class="number">{{ $document->number }}</p>
        <section class="meta">
            <div>
                <p class="label">{{ $document->type === 'receipt' ? 'Received from' : 'Prepared for' }}</p>
                <div class="address"><strong>{{ $document->customer_snapshot['organisation_name'] ?: $document->customer_snapshot['name'] }}</strong>@if ($document->customer_snapshot['organisation_name'])<br>{{ $document->customer_snapshot['name'] }}@endif
                    @if ($document->customer_snapshot['billing_address'])<br>{{ $document->customer_snapshot['billing_address'] }}@endif
                    @if ($document->customer_snapshot['email'])<br>{{ $document->customer_snapshot['email'] }}@endif
                    @if ($document->customer_snapshot['phone'])<br>{{ $document->customer_snapshot['phone'] }}@endif</div>
            </div>
            <div>
                <p class="label">Document details</p>
                <div class="detail"><span>{{ $document->type === 'receipt' ? 'Paid on' : 'Issue date' }}</span>{{ $document->issued_on->format('j F Y') }}</div>
                @if ($document->due_on)<div class="detail"><span>{{ $document->type === 'quotation' ? 'Valid until' : 'Due date' }}</span>{{ $document->due_on->format('j F Y') }}</div>@endif
                @if ($document->invoice)<div class="detail"><span>Invoice</span>{{ $document->invoice->number }}</div>@endif
                @if ($document->payment_method)<div class="detail"><span>Method</span>{{ $document->payment_method }}</div>@endif
                @if ($document->payment_reference)<div class="detail"><span>Reference</span>{{ $document->payment_reference }}</div>@endif
            </div>
        </section>
        <p class="summary">{{ $document->title }}</p>
        @if ($document->type === 'receipt')
            <table><thead><tr><th>Payment received for</th><th class="num">Amount (USD)</th></tr></thead><tbody><tr><td>{{ $document->invoice?->title }} · {{ $document->invoice?->number }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($document->total_cents) }}</td></tr></tbody></table>
        @else
            <table><thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Unit (USD)</th><th class="num">Amount (USD)</th></tr></thead><tbody>
                @foreach ($document->items as $item)<tr><td>{{ $item['description'] }}</td><td class="num">{{ $item['quantity'] }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($item['unit_cents']) }}</td><td class="num">{{ \App\Models\BusinessDocument::usd($item['total_cents']) }}</td></tr>@endforeach
            </tbody></table>
        @endif
        <div class="totals"><div class="total-box"><div class="total-row primary"><span>{{ $document->type === 'receipt' ? 'Amount received' : 'Total (USD)' }}</span><span>{{ \App\Models\BusinessDocument::usd($document->total_cents) }}</span></div>
            @if ($document->type === 'invoice')<div class="total-row"><span>Payments recorded</span><span>{{ \App\Models\BusinessDocument::usd($document->total_cents - $balanceCents) }}</span></div><div class="total-row"><span>Balance due</span><span>{{ \App\Models\BusinessDocument::usd($balanceCents) }}</span></div>@endif
        </div></div>
        @if ($document->notes)<section class="notes"><strong>{{ $document->type === 'receipt' ? 'Payment note' : 'Scope and terms' }}</strong><br>{{ $document->notes }}</section>@endif
        @if ($document->type === 'invoice' && $document->issuer_snapshot['bank_details'])<section class="notes"><strong>Payment details</strong><br>{{ $document->issuer_snapshot['bank_details'] }}</section>@endif
        <footer class="foot">ITM Business Solutions · {{ $document->number }}<br>Only the listed line items are included. Please refer to the written scope and terms for any additional charges.</footer>
    </main>
</body>
</html>
