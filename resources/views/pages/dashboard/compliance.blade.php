<x-layouts::app :title="$company->name">
    <div class="page-shell py-8">
        <a href="{{ route('dashboard') }}" class="text-meta text-teal">&larr; Your workspace</a>
        <h1 class="mt-2 text-h2">{{ $company->name }}</h1>
        <p class="mt-1 text-muted">{{ $engagement->package_snapshot['name'] }}</p>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <x-ui.card title="Next due">
                <p class="mt-2">{{ $next ? $next->type->label().' · '.$next->due_on->format('j M Y') : 'No open deadlines' }}</p>
            </x-ui.card>
            <x-ui.card title="Waiting for your records">
                <p class="mt-2">{{ $awaitingRecords }} {{ Str::plural('item', $awaitingRecords) }}</p>
            </x-ui.card>
            <x-ui.card title="Annual renewal">
                @if ($engagement->renews_on)
                    <p class="mt-2">{{ $engagement->renews_on->format('j M Y') }} · {{ \App\Models\Package::formatUsd($engagement->package_snapshot['agreed_renewal_cents']) }}</p>
                @else
                    <p class="mt-2">No renewal date recorded</p>
                @endif
            </x-ui.card>
        </div>

        <section class="mt-8" aria-labelledby="open-obligations">
            <h2 id="open-obligations" class="text-h3">Open obligations</h2>
            @forelse ($obligations as $obligation)
                <x-ui.card class="mt-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="card-title">{{ $obligation->type->label() }}</h3>
                            <p class="card-meta">{{ $obligation->period }} · Due {{ $obligation->due_on->format('j M Y') }}</p>
                        </div>
                        <x-ui.badge :variant="$obligation->isOverdue() ? 'attention' : 'neutral'">{{ $obligation->isOverdue() ? 'Overdue' : $obligation->status->label() }}</x-ui.badge>
                    </div>
                    @if ($obligation->records_due_on)
                        <p class="mt-2 card-body">Records due {{ $obligation->records_due_on->format('j M Y') }}.</p>
                    @endif
                </x-ui.card>
            @empty
                <p class="mt-3 text-muted">ITM has no open obligations recorded for this company.</p>
            @endforelse
            <div class="mt-4">{{ $obligations->links() }}</div>
        </section>

        <section class="mt-8" aria-labelledby="recent-filings">
            <h2 id="recent-filings" class="text-h3">Recently filed</h2>
            @forelse ($recentlyFiled as $obligation)
                <x-ui.card class="mt-3">
                    <h3 class="card-title">{{ $obligation->type->label() }}</h3>
                    <p class="card-meta">{{ $obligation->period }} · {{ $obligation->filed_on->format('j M Y') }}</p>
                    @if ($obligation->filing_reference)
                        <p class="mt-2 card-body">Reference {{ $obligation->filing_reference }}</p>
                    @endif
                </x-ui.card>
            @empty
                <p class="mt-3 text-muted">No filings recorded yet.</p>
            @endforelse
        </section>
    </div>
</x-layouts::app>
