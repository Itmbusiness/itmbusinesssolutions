<x-layouts::public
    :title="__('Outreach Email Preferences').' | '.config('app.name')"
    :indexable="false"
>
    <div class="page-shell section">
        <x-ui.card class="mx-auto max-w-xl">
            <p class="card-kicker text-teal">{{ __('Outreach preferences') }}</p>
            <h1 class="text-h2 mt-2 font-semibold text-navy">{{ __('Unsubscribe from ITM outreach emails') }}</h1>

            @if (session('status'))
                <x-ui.alert variant="success" class="mt-5" :title="session('status')" />
            @elseif ($prospect->isOptedOut())
                <x-ui.alert variant="info" class="mt-5" :title="__('You are already unsubscribed')">
                    {{ __('We will not send any further outreach follow-ups to :email.', ['email' => $prospect->email ?: $prospect->company_name]) }}
                </x-ui.alert>
            @else
                <p class="card-body mt-3">
                    {{ __('Confirm below to stop receiving outreach follow-up emails from ITM Business Solutions for :target.', ['target' => $prospect->email ?: $prospect->company_name]) }}
                </p>

                <form method="POST" action="{{ route('outreach.unsubscribe.store', $prospect->unsubscribe_token) }}" class="mt-6">
                    @csrf
                    <x-ui.button type="submit">{{ __('Confirm unsubscribe') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-layouts::public>
