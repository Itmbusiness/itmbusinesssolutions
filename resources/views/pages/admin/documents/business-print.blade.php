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
        .toolbar { max-width: 210mm; margin: 20px auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; font-size: 14px; }
        .toolbar a { color: #176f91; }
        .toolbar form { display: flex; align-items: center; gap: 8px; }
        .toolbar select, .toolbar input { border: 1px solid #abc4d0; border-radius: 7px; background: white; padding: 10px; font: inherit; color: #10243d; }
        .toolbar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-left: auto; }
        .toolbar-notice { max-width: 210mm; margin: -8px auto 16px; padding: 12px; background: #dff4e9; color: #145239; border-radius: 8px; font-size: 14px; }
        .toolbar-error { background: #fbe9e6; color: #922b21; }
        .share-status { max-width: 210mm; margin: -8px auto 16px; color: #536c7d; font-size: 13px; }
        button { border: 0; background: #247ba0; color: white; border-radius: 8px; padding: 12px 18px; font: inherit; cursor: pointer; }
        .sheet { position: relative; width: 210mm; min-height: 297mm; margin: 0 auto 28px; padding: 17mm; background: white; box-shadow: 0 14px 38px #10243d20; display: flex; flex-direction: column; }
        .sheet.sample::before { content: 'SAMPLE'; position: absolute; top: 52%; left: 18%; transform: rotate(-32deg); color: #10243d; opacity: .08; font-size: 90px; font-weight: 800; letter-spacing: .1em; pointer-events: none; }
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
        .document-layout-executive .top { margin: -17mm -17mm 0; padding: 17mm; border-bottom: 7px solid #d9ad54; background: linear-gradient(120deg, #09203a, #143c4c); color: #fff; }
        .document-layout-executive .brand img { background: white; }
        .document-layout-executive .brand small, .document-layout-executive .issuer { color: #d2e7ee; }
        .document-layout-executive h1 { margin-top: 32px; }
        .document-layout-executive .number { color: #0e728f; }
        .document-layout-executive th { background: #143c4c; color: white; }
        .document-layout-executive tbody tr:nth-child(even) { background: #f1f6f7; }
        .document-layout-executive .total-box { padding: 16px; border-top: 5px solid #d9ad54; background: #102e3e; color: white; }
        .document-layout-executive .notes { border-left: 4px solid #d9ad54; }
        .document-layout-executive .foot { border-top: 3px solid #102e3e; }
        .document-layout-editorial .top { border-bottom: 1px solid #20262c; }
        .document-layout-editorial .brand img { filter: grayscale(1); }
        .document-layout-editorial .brand small, .document-layout-editorial .issuer, .document-layout-editorial .label { color: #61666b; }
        .document-layout-editorial h1 { letter-spacing: .11em; font-weight: 800; }
        .document-layout-editorial .number { color: #20262c; }
        .document-layout-editorial th { background: #20262c; color: #fff; }
        .document-layout-editorial tbody tr:nth-child(even) { background: #eceef0; }
        .document-layout-editorial .total-box { border: 0; padding: 14px 16px; background: #20262c; color: #fff; }
        .document-layout-editorial .notes { border: 0; border-left: 3px solid #20262c; border-radius: 0; padding-left: 18px; }
        .document-layout-editorial .foot { border-top-color: #20262c; color: #61666b; }
        @page { size: A4; margin: 0; }
        @media print { :root { background: white; } .toolbar, .toolbar-notice, .share-status { display: none; } .sheet { width: 210mm; min-height: 297mm; margin: 0; box-shadow: none; break-after: page; } body { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
        @media screen and (max-width: 800px) { .toolbar { margin: 12px; flex-wrap: wrap; } .sheet { width: 100%; min-height: 0; padding: 24px; } .top, .meta { gap: 12px; } .document-layout-executive .top { margin: -24px -24px 0; padding: 24px; } }
    </style>
</head>
<body class="document-layout-{{ $layout }}">
    <div class="toolbar">
        <a href="{{ $backUrl ?? route('admin.customers.show', $document->customer) }}">&larr; Back to record</a>
        <div class="toolbar-actions">
            <form method="{{ $document->exists ? 'POST' : 'GET' }}" action="{{ $document->exists ? route('admin.business-documents.layout', $document) : request()->url() }}">
                @if ($document->exists) @csrf @method('PATCH') @endif
                <label for="print-layout">A4 layout</label>
                <select id="print-layout" name="layout">
                    @foreach (\App\Support\Documents\DocumentLayout::options() as $key => $option)
                        <option value="{{ $key }}" @selected($layout === $key)>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                <button type="submit">{{ $document->exists ? 'Save layout' : 'Preview layout' }}</button>
            </form>
            <button type="button" onclick="window.print()">Print or save A4 PDF</button>
            @if ($pdfUrl ?? false)
                <a href="{{ $pdfUrl }}" download>Download PDF</a>
                <button id="share-document" type="button" data-pdf-url="{{ $pdfUrl }}" data-filename="{{ $document->number }}.pdf" disabled>Preparing share file…</button>
            @endif
        </div>
    </div>
    @if ($pdfUrl ?? false)<p id="share-status" class="share-status" role="status" aria-live="polite">Share sends the PDF file to an app on your device. The recipient does not need dashboard access.</p>@endif
    @if (session('status')) <p class="toolbar-notice" role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <p class="toolbar-notice toolbar-error" role="alert">{{ $errors->first() }}</p> @endif
    @if ($document->exists && $document->type === 'quotation')
        <div class="toolbar">
            @if ($document->invoices->isNotEmpty())
                <a href="{{ route('admin.business-documents.show', $document->invoices->first()) }}">Open invoice {{ $document->invoices->first()->number }} &rarr;</a>
            @else
                <form method="POST" action="{{ route('admin.business-documents.convert', $document) }}">
                    @csrf
                    <label for="invoice-due">Invoice due date</label>
                    <input id="invoice-due" type="date" name="due_on" min="{{ today('Africa/Harare')->toDateString() }}" value="{{ old('due_on', today('Africa/Harare')->addDays(14)->toDateString()) }}" required>
                    <button type="submit">Create invoice from quotation</button>
                </form>
            @endif
        </div>
    @endif
    @if ($document->exists && $document->quotation) <p class="toolbar-notice">Created from <a href="{{ route('admin.business-documents.show', $document->quotation) }}">{{ $document->quotation->number }}</a></p> @endif
    @if ($document->exists && $document->clientQuote && $document->lead_id) <p class="toolbar-notice">Created from accepted <a href="{{ route('admin.leads.quotes.print', [$document->lead_id, $document->clientQuote]) }}">online quotation version {{ $document->clientQuote->version }}</a></p> @endif
    @if ($document->exists && $document->invoice) <p class="toolbar-notice">Payment for <a href="{{ route('admin.business-documents.show', $document->invoice) }}">{{ $document->invoice->number }}</a></p> @endif
    <main @class(['sheet', 'sample' => $sample ?? false])>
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
        <footer class="foot">ITM Business Solutions · {{ $document->number }}<br>{{ ($sample ?? false) ? 'Sample layout only — not a valid business document.' : 'Only the listed line items are included. Please refer to the written scope and terms for any additional charges.' }}</footer>
    </main>
    @if ($pdfUrl ?? false)
        <script>
            (() => {
                const button = document.getElementById('share-document');
                const status = document.getElementById('share-status');
                let file = null;

                fetch(button.dataset.pdfUrl, { credentials: 'same-origin', headers: { Accept: 'application/pdf' } })
                    .then(response => {
                        if (!response.ok) throw new Error('PDF unavailable');
                        return response.blob();
                    })
                    .then(blob => {
                        file = new File([blob], button.dataset.filename, { type: 'application/pdf' });
                        button.textContent = navigator.share && navigator.canShare?.({ files: [file] }) ? 'Share PDF to an app' : 'Download PDF to share';
                        button.disabled = false;
                    })
                    .catch(() => {
                        button.textContent = 'Download PDF to share';
                        button.disabled = false;
                    });

                button.addEventListener('click', async () => {
                    if (file && navigator.share && navigator.canShare?.({ files: [file] })) {
                        try {
                            await navigator.share({ files: [file], title: button.dataset.filename });
                            status.textContent = 'Choose an app to send the PDF.';
                            return;
                        } catch (error) {
                            if (error.name === 'AbortError') return;
                        }
                    }
                    window.location.href = button.dataset.pdfUrl;
                    status.textContent = 'PDF download started. Share the saved file from your device.';
                });
            })();
        </script>
    @endif
</body>
</html>
