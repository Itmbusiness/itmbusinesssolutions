<x-layouts::admin :title="__('Overview')">
    <header>
        <p class="text-eyebrow uppercase text-teal">{{ __('Admin') }}</p>
        <h1 class="mt-2 text-h2">{{ __('Work needing attention') }}</h1>
        <p class="mt-2 text-muted">{{ __('Start with conversations and enquiries that need a reply.') }}</p>
    </header>

    <section class="priority-panel mt-6" aria-labelledby="admin-priority-heading">
        <div>
            <p class="card-kicker">{{ __('Next action') }}</p>
            <h2 id="admin-priority-heading" class="mt-2 text-h3 font-semibold">{{ $awaitingResponseCount > 0 ? __('Reply to unanswered enquiries') : ($pendingBookings > 0 ? __('Confirm consultation requests') : ($openInbox > 0 ? __('Review open conversations') : ($complianceDueCount > 0 ? __('Review compliance deadlines') : __('You are up to date')))) }}</h2>
            <p class="mt-2 text-ink">
                {{ trans_choice('{1} :count enquiry needs a first response|[0,2,*] :count enquiries need a first response', $awaitingResponseCount, ['count' => $awaitingResponseCount]) }}
                ·
                {{ trans_choice('{1} :count conversation is open|[0,2,*] :count conversations are open', $openInbox, ['count' => $openInbox]) }}
                · {{ trans_choice('{1} :count booking needs confirmation|[0,2,*] :count bookings need confirmation', $pendingBookings, ['count' => $pendingBookings]) }}
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($awaitingResponseCount > 0)
                <x-ui.button :href="route('admin.leads.index', ['response' => 'waiting'])">{{ __('Open response queue') }}</x-ui.button>
            @endif
            @if ($pendingBookings > 0)
                <x-ui.button variant="secondary" :href="route('admin.consultations.index', ['booking_status' => 'requested']).'#booking-requests'">{{ __('Review bookings') }}</x-ui.button>
            @endif
            @if ($complianceDueCount > 0)
                <x-ui.button variant="secondary" :href="route('admin.dashboard').'#compliance-work-heading'">{{ __('Review deadlines') }}</x-ui.button>
            @endif
            <x-ui.button variant="secondary" :href="route('admin.inbox.index', ['status' => 'open'])">{{ __('Open inbox') }}</x-ui.button>
        </div>
    </section>

    <section class="mt-8" aria-labelledby="admin-summary-heading">
    <h2 id="admin-summary-heading" class="text-h3">{{ __('At a glance') }}</h2>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            [__('Open conversations'), $openInbox, __('Messages awaiting staff action'), route('admin.inbox.index', ['status' => 'open']), 'chat-circle-dots'],
            [__('Awaiting response'), $awaitingResponseCount, __('Open leads without a recorded reply'), route('admin.leads.index', ['response' => 'waiting']), 'clock'],
            [__('Open leads'), $openLeads, __(':count new', ['count' => $newLeads]), route('admin.leads.index'), 'users'],
            [__('Booking requests'), $pendingBookings, __('Waiting for confirmation'), route('admin.consultations.index', ['booking_status' => 'requested']).'#booking-requests', 'calendar-check'],
            [__('Compliance due'), $complianceDueCount, __('Due or overdue within 30 days'), route('admin.dashboard').'#compliance-work-heading', 'calendar-blank'],
            [__('Quotes awaiting acceptance'), $quotesAwaitingAcceptance, __('Issued and still valid'), route('admin.leads.index', ['quotes' => 'awaiting']), 'file-text'],
            [__('Converted leads'), $convertedLeads, __('Of :total leads, all time', ['total' => $totalLeads]), route('admin.leads.index'), 'check-circle'],
            [__('Articles due review'), $staleArticles, __('Of :total articles', ['total' => $articleCount]), route('admin.articles.index'), 'file-text'],
            [__('Connected integrations'), $connectedIntegrations.'/'.$totalIntegrations, __('Channels, analytics & review links'), route('admin.integrations.index'), 'share-network'],
        ] as [$label, $value, $note, $route, $icon])
            <x-ui.dashboard-stat :label="$label" :value="$value" :note="$note" :href="$route" :icon="$icon" />
        @endforeach
    </div>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <section class="card" aria-labelledby="lead-trend-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="card-kicker">{{ __('Enquiry activity') }}</p>
                    <h2 id="lead-trend-heading" class="mt-1 text-h3">{{ __('Requests by week') }}</h2>
                </div>
                <a href="{{ route('admin.leads.index') }}" class="text-meta font-semibold text-teal">{{ __('View leads') }} &rarr;</a>
            </div>
            <p class="card-meta mt-2">{{ __('Last six weeks, based on when enquiries were received.') }}</p>
            <ol class="dashboard-trend mt-6" aria-label="{{ __('Weekly enquiry counts') }}">
                @foreach ($leadTrend as $week)
                    <li>
                        <span class="dashboard-trend-value">{{ $week['count'] }}</span>
                        <span class="dashboard-trend-track"><span style="height: {{ $week['count'] === 0 ? 0 : max(4, round($week['count'] / $leadTrendMax * 100)) }}%"></span></span>
                        <span class="dashboard-trend-label">{{ $week['label'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="card" aria-labelledby="agenda-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="card-kicker">{{ __('Next seven days') }}</p>
                    <h2 id="agenda-heading" class="mt-1 text-h3">{{ __('Consultation agenda') }}</h2>
                </div>
                <a href="{{ route('admin.consultations.index') }}" class="text-meta font-semibold text-teal">{{ __('Calendar and bookings') }} &rarr;</a>
            </div>
            @forelse ($upcomingBookings as $booking)
                <a class="dashboard-work-row" href="{{ route('admin.consultations.index', ['booking' => $booking->id]).'#booking-'.$booking->id }}">
                    <span class="font-semibold">{{ $booking->slot->startsInHarare()->format('D, j M · H:i') }}</span>
                    <span class="min-w-0 flex-1 truncate">{{ $booking->name }} · {{ $booking->slot->service->name }}</span>
                    <span class="card-meta">{{ $booking->status->label() }}</span>
                </a>
            @empty
                <p class="mt-5 text-muted">{{ __('No consultation bookings in the next seven days.') }}</p>
            @endforelse
        </section>
    </div>

    <section class="mt-8" aria-labelledby="compliance-work-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="compliance-work-heading" class="text-h3">{{ __('Compliance deadlines') }} <span class="text-muted">({{ $complianceDueCount }})</span></h2>
            <a href="{{ route('admin.compliance.index') }}" class="text-meta font-semibold text-teal">{{ __('All companies') }} &rarr;</a>
        </div>
        @if ($complianceDue->isEmpty())
            <x-ui.empty-state class="mt-4" :title="__('No deadlines due within 30 days')">{{ __('Active client obligations will appear here as their due dates approach.') }}</x-ui.empty-state>
        @else
            <x-ui.table class="mt-4" :caption="__('Active obligations due or overdue within 30 days')">
                <thead><tr><th scope="col">{{ __('Company') }}</th><th scope="col">{{ __('Obligation') }}</th><th scope="col">{{ __('Due') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                <tbody>
                    @foreach ($complianceDue as $obligation)
                        <tr>
                            <th scope="row"><a href="{{ route('admin.compliance.show', $obligation->engagement->company) }}">{{ $obligation->engagement->company->name }}</a></th>
                            <td>{{ $obligation->type->label() }}</td>
                            <td>{{ $obligation->due_on->format('j M Y') }}</td>
                            <td>{{ $obligation->isOverdue() ? __('Overdue') : $obligation->status->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="awaiting-response">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="awaiting-response" class="text-h3">{{ __('No response recorded') }} <span class="text-muted">({{ $awaitingResponseCount }})</span></h2>
            <a href="{{ route('admin.leads.index', ['response' => 'waiting']) }}" class="text-meta font-semibold text-teal">{{ __('View response queue') }} &rarr;</a>
        </div>

        @if ($awaitingResponseLeads->isEmpty())
            <x-ui.empty-state class="mt-4" :title="__('All open requests have a recorded response')">
                {{ __('New enquiries with no recorded human reply will appear here.') }}
            </x-ui.empty-state>
        @else
            <x-ui.table class="mt-4" :caption="__('Oldest open requests with no response recorded')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Reference') }}</th>
                        <th scope="col">{{ __('Name') }}</th>
                        <th scope="col">{{ __('Owner') }}</th>
                        <th scope="col">{{ __('Waiting') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($awaitingResponseLeads as $lead)
                        <tr>
                            <th scope="row" class="font-mono font-normal"><a href="{{ route('admin.leads.show', $lead) }}">{{ $lead->reference }}</a></th>
                            <td>{{ $lead->name }}</td>
                            <td>{{ $lead->assignee?->name ?? __('Unassigned') }}</td>
                            <td>{{ $lead->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="recent-leads">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="recent-leads" class="text-h3">{{ __('Recent requests') }}</h2>
            <a href="{{ route('admin.leads.index') }}" class="text-meta font-semibold text-teal">{{ __('All leads') }} &rarr;</a>
        </div>

        @if ($recentLeads->isEmpty())
            <x-ui.empty-state class="mt-4" :title="__('No requests yet')">
                {{ __('Quotation requests from the website will appear here.') }}
            </x-ui.empty-state>
        @else
            <x-ui.table class="mt-4" :caption="__('Recent requests')">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Reference') }}</th>
                        <th scope="col">{{ __('Name') }}</th>
                        <th scope="col">{{ __('Service') }}</th>
                        <th scope="col">{{ __('Status') }}</th>
                        <th scope="col">{{ __('Received') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentLeads as $lead)
                        <tr>
                            <th scope="row" class="font-mono font-normal">
                                <a href="{{ route('admin.leads.show', $lead) }}">{{ $lead->reference }}</a>
                            </th>
                            <td>{{ $lead->name }}</td>
                            <td class="text-muted">{{ $lead->service?->name ?? __('Not specified') }}</td>
                            <td><x-ui.badge :variant="$lead->status->badge()">{{ $lead->status->label() }}</x-ui.badge></td>
                            <td class="text-muted">{{ $lead->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        @endif
    </section>
</x-layouts::admin>
