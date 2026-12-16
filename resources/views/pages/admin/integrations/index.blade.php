<x-layouts::admin :title="__('Connections')">
    <x-admin.header :title="__('Connections & Integrations')">
        <x-ui.button variant="secondary" :href="route('admin.inbox.index')">
            {{ __('Open Inbox') }}
        </x-ui.button>
    </x-admin.header>

    <p class="card-body mt-2 max-w-[70ch]">
        {{ __('Connect messaging channels, analytics and Google Reviews in one place — no server file editing required. API keys and mailbox passwords are encrypted at rest with AES-256 and verified immediately with Test Connection.') }}
    </p>

    <x-admin.readiness-bar
        :total-count="$totalCount"
        :connected-count="$connectedCount"
        :attention-count="$attentionCount"
        :readiness-checks="$readinessChecks"
        :filter="$filter"
        :search="$search"
    />

    @if ($cards === [])
        <x-ui.empty-state class="mt-6" :title="__('No connectors match this filter')">
            {{ __('Clear the search or switch back to All to view every available integration.') }}
        </x-ui.empty-state>
    @else
        <div class="mt-6 grid items-start gap-5 lg:grid-cols-2">
            @foreach ($cards as $card)
                <x-admin.integration-card :card="$card" :expanded="$openConnector === $card['key']" />
            @endforeach
        </div>
    @endif
</x-layouts::admin>
