<x-layouts::app title="Written quotations">
    <div class="page-shell py-8">
        <a href="{{ route('dashboard') }}" class="text-meta text-teal">&larr; Your workspace</a>
        <h1 class="mt-2 text-h2">Written quotations</h1>
        @if (session('status'))
            <x-ui.alert class="mt-4" variant="success" :title="session('status')" />
        @endif
        @error('accepted')
            <x-ui.alert class="mt-4" variant="problem" :title="$message" />
        @enderror
        @forelse ($quotes as $quote)
            <x-ui.card class="mt-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="card-title">{{ $quote->title }}</h2>
                        <p class="card-meta">Version {{ $quote->version }} · Valid through {{ $quote->valid_until->format('j M Y') }}</p>
                    </div>
                    <x-ui.badge :variant="$quote->accepted_at ? 'success' : 'neutral'">{{ $quote->statusLabel() }}</x-ui.badge>
                </div>
                <p class="mt-4 font-semibold">Initial total {{ \App\Models\Package::formatUsd($quote->first_year_cents) }}</p>
                @if ($quote->renewal_cents)
                    <p class="mt-1 card-body">Annual renewal {{ \App\Models\Package::formatUsd($quote->renewal_cents) }}</p>
                @endif
                <p class="mt-4 whitespace-pre-line card-body">{{ $quote->scope }}</p>
                @if ($quote->canAccept())
                    <form method="POST" action="{{ route('client-quotes.accept', $quote) }}" class="mt-5 flex flex-col gap-3">
                        @csrf
                        <x-ui.choice type="checkbox" name="accepted" value="1" required>I accept this version and its terms.</x-ui.choice>
                        <x-ui.button type="submit" class="self-start">Accept quotation</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <p class="mt-4 text-muted">ITM has not issued you an online quotation yet.</p>
        @endforelse
        <div class="mt-5">{{ $quotes->links() }}</div>
    </div>
</x-layouts::app>
