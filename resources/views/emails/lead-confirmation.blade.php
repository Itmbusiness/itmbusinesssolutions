@php
    $quote = \App\Support\InstantQuote::forLead($lead);
@endphp
@component('mail::message')
# Your Instant Quotation — {{ $lead->reference }}

Hi {{ $lead->name }},

Thank you for contacting **{{ config('app.name') }}**. Here is your instant indicative quotation based on our published fees — we will gather any remaining company details once we start talking on {{ $lead->preferred_channel }}.

@if ($quote['lines'] !== [])
@component('mail::table')
| Service / Package | ITM Published Fee |
| :--- | ---: |
@foreach ($quote['lines'] as $line)
| {{ $line['label'] }} | **{{ $line['amount_label'] }}** |
@endforeach
@if ($quote['subtotal_label'])
| **Indicative Total** | **{{ $quote['subtotal_label'] }}** |
@endif
@endcomponent
@endif

@if ($quote['renewal_label'])
**Annual renewal (from year 2):** {{ $quote['renewal_label'] }}
@endif

@if ($quote['statutory_note'])
**Statutory fees note:** {{ $quote['statutory_note'] }}
@endif

**Reference:** {{ $lead->reference }}  
**Valid until:** {{ $quote['valid_until'] }}

@component('mail::button', ['url' => $quote['pdf_url']])
Download Instant Quote (PDF)
@endcomponent

No payment or documents are required right now — just reply to this email or message us on WhatsApp with reference **{{ $lead->reference }}** whenever you are ready to proceed.

You can also [track your request online]({{ route('track') }}) at any time.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
