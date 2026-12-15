<x-mail::message>
# Your written quotation is ready

Sign in to review version {{ $quote->version }} and its prices, scope and validity date.

<x-mail::button :url="route('client-quotes.index')">
Review quotation
</x-mail::button>
</x-mail::message>
