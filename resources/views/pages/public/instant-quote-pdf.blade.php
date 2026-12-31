<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Instant Quotation {{ $quote['reference'] }} — {{ $quote['issuer_name'] }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #0f2538; font-size: 11px; line-height: 1.5; margin: 0; }
        .header { background: #0b1c31; color: #ffffff; padding: 20px 24px; border-radius: 8px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 17px; font-weight: bold; letter-spacing: -0.01em; margin: 0; }
        .brand-sub { font-size: 10px; color: #b7d2df; margin-top: 3px; }
        .doc-label { text-align: right; font-size: 10px; text-transform: uppercase; letter-spacing: 0.14em; color: #7ad5e6; }
        .doc-ref { text-align: right; font-size: 16px; font-weight: bold; margin-top: 2px; color: #ffffff; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .meta-grid td { vertical-align: top; width: 50%; padding: 12px 14px; border: 1px solid #d9e4ea; background: #f8fbfc; }
        .meta-kicker { font-size: 9px; text-transform: uppercase; letter-spacing: 0.1em; color: #197c90; font-weight: bold; margin: 0 0 5px; }
        .meta-val { font-size: 11.5px; font-weight: bold; color: #0b1c31; margin: 0; }
        .meta-small { font-size: 10px; color: #4b6172; margin: 2px 0 0; }
        .items { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .items th { background: #eaf3f6; color: #0b1c31; font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.08em; padding: 9px 12px; text-align: left; border-bottom: 2px solid #197c90; }
        .items th.num, .items td.num { text-align: right; white-space: nowrap; }
        .items td { padding: 11px 12px; border-bottom: 1px solid #e1ebf0; vertical-align: top; }
        .item-title { font-weight: bold; color: #0b1c31; font-size: 11.5px; }
        .item-desc { color: #4b6172; font-size: 10px; margin-top: 3px; }
        .totals { width: 290px; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        .totals td { padding: 7px 10px; border-bottom: 1px solid #e1ebf0; }
        .totals .grand td { background: #0b1c31; color: #ffffff; font-weight: bold; font-size: 12.5px; border-bottom: none; }
        .note-box { margin-top: 18px; padding: 12px 14px; border-left: 4px solid #197c90; background: #f4f9fb; font-size: 10px; color: #243b4d; }
        .note-title { font-weight: bold; color: #0b1c31; margin-bottom: 4px; }
        .footer { margin-top: 26px; padding-top: 12px; border-top: 1px solid #d9e4ea; font-size: 9.5px; color: #5b7284; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">{{ $quote['issuer_name'] }}</p>
                    <p class="brand-sub">
                        {{ collect([$quote['issuer_address'], $quote['issuer_phone'], $quote['issuer_email']])->filter()->implode(' · ') }}
                    </p>
                </td>
                <td>
                    <div class="doc-label">Instant Indicative Quotation</div>
                    <div class="doc-ref">{{ $quote['reference'] }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-grid">
        <tr>
            <td>
                <p class="meta-kicker">Prepared for</p>
                <p class="meta-val">{{ $quote['client_name'] }}</p>
                @if ($quote['organisation'])
                    <p class="meta-small">{{ $quote['organisation'] }}</p>
                @endif
                <p class="meta-small">{{ $quote['client_email'] }}</p>
                @if ($quote['client_phone'])
                    <p class="meta-small">{{ $quote['client_phone'] }}</p>
                @endif
            </td>
            <td>
                <p class="meta-kicker">Quotation details</p>
                <p class="meta-small"><strong>Issued:</strong> {{ $quote['issued_date'] }}</p>
                <p class="meta-small"><strong>Valid for 14 days:</strong> Until {{ $quote['valid_until'] }}</p>
                <p class="meta-small"><strong>Currency:</strong> United States Dollars (USD)</p>
                @if ($quote['turnaround'])
                    <p class="meta-small"><strong>Typical turnaround:</strong> {{ $quote['turnaround'] }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Service / Package</th>
                <th class="num">ITM Published Fee</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($quote['lines'] as $line)
                <tr>
                    <td>
                        <div class="item-title">{{ $line['label'] }}</div>
                        @if ($line['description'])
                            <div class="item-desc">{{ $line['description'] }}</div>
                        @endif
                    </td>
                    <td class="num"><strong>{{ $line['amount_label'] }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td>
                        <div class="item-title">Custom Scope Assessment</div>
                        <div class="item-desc">Our consultant will confirm the exact services and fees with you shortly.</div>
                    </td>
                    <td class="num"><strong>Confirmed on review</strong></td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($quote['subtotal_label'])
        <table class="totals">
            <tr class="grand">
                <td>Indicative Total</td>
                <td style="text-align: right;">{{ $quote['subtotal_label'] }}</td>
            </tr>
            @if ($quote['renewal_label'])
                <tr>
                    <td>Annual renewal (from year 2)</td>
                    <td style="text-align: right;"><strong>{{ $quote['renewal_label'] }}</strong></td>
                </tr>
            @endif
        </table>
    @endif

    <div class="note-box">
        <div class="note-title">Separated-fee assurance &amp; next steps</div>
        @if ($quote['statutory_note'])
            <p style="margin: 0 0 6px;"><strong>Statutory / authority fees:</strong> {{ $quote['statutory_note'] }}</p>
        @endif
        <p style="margin: 0;">
            This instant quotation reflects ITM Business Solutions’ current published professional fees for standard scope. No payment or documents are required right now — reply on WhatsApp or email with reference <strong>{{ $quote['reference'] }}</strong> and our consultant will confirm any statutory authority disbursements and start immediately once you approve.
        </p>
    </div>

    <div class="footer">
        {{ $quote['issuer_name'] }} · Harare, Zimbabwe · Generated instantly at itmbusinesssolutions.co.zw
    </div>
</body>
</html>
