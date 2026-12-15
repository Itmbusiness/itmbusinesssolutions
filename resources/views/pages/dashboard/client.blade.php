<div class="page-shell py-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-eyebrow uppercase text-teal">Workspace</p>
            <h1 class="mt-2 text-h2">{{ __('Your requests') }}</h1>
            <p class="mt-2 text-muted">{{ __('Follow the requests you have sent to ITM.') }}</p>
        </div>
    </header>

    @if (session('status'))
        <x-ui.alert class="mt-6" variant="success" title="{{ session('status') }}" />
    @endif

    <section class="priority-panel mt-6" aria-labelledby="client-priority-heading">
        <div>
            <p class="card-kicker">{{ __('Your next step') }}</p>
            <h2 id="client-priority-heading" class="mt-2 text-h3 font-semibold">{{ $awaitingInformationCount > 0 ? __('Provide details for your request') : ($openLeadCount > 0 ? __('Check your request progress') : __('Ready to get started?')) }}</h2>
            <p class="mt-2 text-ink">{{ $awaitingInformationCount > 0 ? __(':count request(s) are waiting for information from you.', ['count' => $awaitingInformationCount]) : ($openLeadCount > 0 ? __('Your open requests and latest updates are ready to review.') : __('Tell us what your business needs and receive a written quotation.')) }}</p>
        </div>
        <x-ui.button :href="$openLeadCount > 0 ? route('service-requests.index') : route('service-requests.create')">{{ $openLeadCount > 0 ? __('Review requests') : __('Request a service') }}</x-ui.button>
    </section>

    <section class="mt-8" aria-labelledby="client-summary-heading">
    <h2 id="client-summary-heading" class="text-h3">{{ __('At a glance') }}</h2>
    <div class="mt-6 grid gap-3.5 sm:grid-cols-3">
        <x-ui.dashboard-stat :label="__('Open requests')" :value="$openLeadCount" :note="__('Current open status')" :href="route('service-requests.index')" />
        <x-ui.dashboard-stat :label="__('Awaiting information')" :value="$awaitingInformationCount" :note="__('ITM may need more details')" :href="route('service-requests.index')" />
        <x-ui.dashboard-stat :label="__('All requests')" :value="$leadCount" :note="__('Since you joined')" :href="route('service-requests.index')" />
    </div>
    </section>

    <x-ui.alert class="mt-3.5" variant="info" title="Requirements may change after assessment">
        This workspace helps you prepare. A consultant confirms the final list of
        documents in your written quotation.
    </x-ui.alert>

    @if (auth()->user()->isClient())
        <div class="mt-4">
            <x-ui.button variant="secondary" :href="route('client-quotes.index')">Review written quotations</x-ui.button>
        </div>
    @endif

    @if ($complianceCompanies->isNotEmpty())
        <section class="mt-8" aria-labelledby="dash-compliance">
            <h2 id="dash-compliance" class="text-h3">Company compliance</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($complianceCompanies as $company)
                    <x-ui.card>
                        <a class="font-semibold" href="{{ route('compliance.show', $company) }}">{{ $company->name }}</a>
                        <p class="card-meta mt-1">View due dates, work in progress and recent filings.</p>
                    </x-ui.card>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-8" aria-labelledby="dash-consultations">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="dash-consultations" class="text-h3">Business consultations</h2>
            <x-ui.button variant="secondary" :href="route('consultations.index')">Book a consultation</x-ui.button>
        </div>
        @foreach ($consultations as $booking)
            <x-ui.card class="mt-3">
                <h3 class="card-title">{{ $booking->service_snapshot['name'] }}</h3>
                <p class="card-meta">{{ $booking->slot->startsInHarare()->format('j M Y, H:i') }} Zimbabwe time · {{ $booking->status->label() }} · {{ $booking->reference }}</p>
                @if ($booking->status === \App\Enums\ConsultationStatus::Confirmed && $booking->joining_details)
                    <p class="card-body mt-2">{{ $booking->joining_details }}</p>
                @endif
            </x-ui.card>
        @endforeach
    </section>

    <section class="mt-8" aria-labelledby="dash-applications">
        <h2 id="dash-applications" class="text-h3">{{ __('Latest requests') }}</h2>

        @if ($leads->isEmpty())
            <x-ui.empty-state class="mt-3.5" title="No requests yet">
                When you request a service, it will appear here with its progress.

                <x-slot:action>
                    <x-ui.button variant="secondary" icon="paper-plane-tilt" href="{{ route('service-requests.create') }}">
                        {{ __('Request a Service') }}
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table class="mt-3.5" :caption="__('Your five most recent requests')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Reference') }}</th>
                        <th scope="col">{{ __('Service') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col">{{ __('Sent') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($leads as $lead)
                        <tr>
                            <th scope="row" class="font-mono font-normal">{{ $lead->reference }}</th>
                            <td class="text-muted">{{ $lead->service?->name ?? __('Not specified') }}</td>
                            <td><x-ui.badge :variant="$lead->status->badge()">{{ $lead->status->label() }}</x-ui.badge></td>
                            <td class="text-muted">{{ $lead->created_at->format('j M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>

            <x-ui.button class="mt-3.5" variant="secondary" :href="route('service-requests.index')">
                {{ __('View all requests') }}
            </x-ui.button>
        @endif
    </section>
</div>
