<x-layouts::admin :title="$lead->reference">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.leads.index') }}" class="text-meta text-teal">&larr; {{ __('All leads') }}</a>
            <h1 class="mt-2 font-mono text-h2">{{ $lead->reference }}</h1>
            <p class="card-meta mt-1">{{ __('Received :date', ['date' => $lead->created_at->format('j M Y, H:i')]) }}</p>
        </div>
        <x-ui.badge :variant="$lead->status->badge()">{{ $lead->status->label() }}</x-ui.badge>
    </header>

    <div class="mt-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="flex flex-col gap-4">
            <x-ui.card>
                <h2 class="card-title">{{ __('Contact') }}</h2>
                <div class="mt-3 rounded-control border border-line p-4">
                    <p class="text-meta font-semibold">{{ __('ITM customer record') }}</p>
                    @if ($lead->customer)
                        <p class="mt-1 text-meta"><a href="{{ route('admin.customers.show', $lead->customer) }}" class="text-teal">{{ $lead->customer->displayName() }} →</a></p>
                    @else
                        <p class="mt-1 text-meta text-muted">{{ __('This enquiry has not yet been linked to a customer.') }}</p>
                    @endif
                    <form method="POST" action="{{ route('admin.leads.customer.store', $lead) }}" class="mt-3 flex flex-wrap items-end gap-2">
                        @csrf
                        <x-ui.field label="Existing customer" for="lead-customer"><x-ui.select id="lead-customer" name="customer_id"><option value="">{{ __('Create a customer from this enquiry') }}</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->displayName() }}</option>@endforeach</x-ui.select></x-ui.field>
                        <x-ui.button type="submit" variant="secondary">{{ $lead->customer ? __('Open or relink customer') : __('Add to customers') }}</x-ui.button>
                    </form>
                </div>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        __('Name') => $lead->name,
                        __('Email') => $lead->email,
                        __('Phone') => $lead->phone,
                        __('Preferred channel') => Str::headline($lead->preferred_channel),
                        __('Organisation') => $lead->organisation_name,
                        __('Organisation status') => $lead->organisation_status ? Str::headline($lead->organisation_status) : null,
                        __('Urgency') => $lead->urgency ? Str::headline($lead->urgency) : null,
                        __('Source') => Str::headline($lead->source),
                        __('Assigned at') => $lead->assigned_at?->format('j M Y, H:i'),
                        __('First human response') => $lead->first_responded_at?->format('j M Y, H:i'),
                        __('Response recorded by') => $lead->responseRecorder?->name,
                        __('Campaign source') => $lead->utm_source,
                        __('Campaign medium') => $lead->utm_medium,
                        __('Campaign name') => $lead->utm_campaign,
                    ] as $label => $value)
                        <div>
                            <dt class="card-meta">{{ $label }}</dt>
                            <dd class="text-ink">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            @if ($lead->inboxConversations->isNotEmpty())
                <x-ui.card>
                    <h2 class="card-title">{{ __('Conversations') }}</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($lead->inboxConversations as $conversation)
                            <li><a href="{{ route('admin.inbox.show', $conversation) }}" class="text-meta font-semibold text-teal">{{ ucfirst($conversation->channel) }} · {{ ucfirst($conversation->status) }} →</a></li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-ui.card>
                <h2 class="card-title">Documents</h2>
                <form method="POST" action="{{ route('admin.documents.generate', $lead) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    @csrf
                    <x-ui.field label="Template" for="document-template"><x-ui.select id="document-template" name="template_id" required>
                        <option value="">Choose a template</option>
                        @foreach ($documentTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach
                    </x-ui.select></x-ui.field>
                    <x-ui.button type="submit">Generate draft</x-ui.button>
                </form>
                <ul class="mt-4 space-y-2">
                    @foreach ($generatedDocuments as $document)
                        <li><a href="{{ route('admin.documents.show', $document) }}" class="text-meta font-semibold text-teal">{{ $document->title }}</a> <span class="card-meta">· {{ $document->created_at->format('j M Y') }}</span></li>
                    @endforeach
                </ul>
            </x-ui.card>

            @if ($lead->assignee && ! $lead->assignee->isAdmin())
                <x-ui.alert variant="attention" :title="__('Review this assignment')">
                    {{ __('This lead is assigned to an account that does not manage ITM Business Solutions leads. Reassign it to an administrator.') }}
                </x-ui.alert>
            @endif

            <x-ui.card>
                <h2 class="card-title">{{ __('What they asked for') }}</h2>
                <dl class="mt-4 flex flex-col gap-4">
                    <div>
                        <dt class="card-meta">{{ __('Service') }}</dt>
                        <dd class="text-ink">
                            @if ($lead->service)
                                <a href="{{ route('services.show', $lead->service) }}">{{ $lead->service->name }}</a>
                            @else
                                {{ __('Not specified') }}
                            @endif
                        </dd>
                    </div>
                    @if ($snapshot = $lead->package_snapshot)
                        <div>
                            <dt class="card-meta">{{ __('Requested package') }}</dt>
                            <dd class="text-ink">{{ $snapshot['name'] }}</dd>
                            @if ($snapshot['first_year_cents'] !== null)
                                <dd class="card-meta">
                                    {{ __('Advertised prices were :first for year one and :renewal for annual renewal.', [
                                        'first' => \App\Models\Package::formatUsd($snapshot['first_year_cents']),
                                        'renewal' => \App\Models\Package::formatUsd($snapshot['renewal_cents']),
                                    ]) }}
                                </dd>
                            @endif
                        </div>
                    @endif
                    <div>
                        <dt class="card-meta">{{ __('Goal') }}</dt>
                        <dd class="text-ink">{{ $lead->goal ? Str::headline($lead->goal) : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="card-meta">{{ __('Message') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-ink">{{ $lead->message ?: '—' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="card-title">Written quotations</h2>
                @foreach ($clientQuotes as $clientQuote)
                    <div class="mt-3 border-b border-line-soft pb-3">
                        <p class="card-body">{{ $clientQuote->title }} · Version {{ $clientQuote->version }} · {{ $clientQuote->statusLabel() }} · {{ \App\Models\Package::formatUsd($clientQuote->first_year_cents) }} · <a href="{{ route('admin.leads.quotes.print', [$lead, $clientQuote]) }}" class="text-teal">Print A4</a></p>
                        @if ($clientQuote->invoice)
                            <a href="{{ route('admin.business-documents.show', $clientQuote->invoice) }}" class="mt-2 inline-block text-meta font-semibold text-teal">Open invoice {{ $clientQuote->invoice->number }} &rarr;</a>
                        @elseif ($clientQuote->accepted_at && $lead->customer && $clientQuote->first_year_cents > 0)
                            <form method="POST" action="{{ route('admin.leads.quotes.invoice', [$lead, $clientQuote]) }}" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <x-ui.field label="Invoice due date" for="online-invoice-due-{{ $clientQuote->id }}"><x-ui.input id="online-invoice-due-{{ $clientQuote->id }}" name="due_on" type="date" :value="old('due_on', today('Africa/Harare')->addDays(14)->toDateString())" required /></x-ui.field>
                                <x-ui.button type="submit" variant="secondary">Create invoice from accepted quote</x-ui.button>
                            </form>
                        @elseif ($clientQuote->accepted_at && ! $lead->customer)
                            <p class="card-meta mt-2">Link this enquiry to a customer to create its invoice.</p>
                        @endif
                    </div>
                @endforeach
                @if ($errors->has('quote') || $errors->has('due_on'))<x-ui.alert class="mt-3" variant="problem" title="Check invoice details">{{ $errors->first('quote') ?: $errors->first('due_on') }}</x-ui.alert>@endif
                @unless ($clientQuotes->contains(fn ($clientQuote) => $clientQuote->accepted_at !== null))
                    <p class="card-meta mt-2">Issue to a verified client account. A new version replaces any version awaiting acceptance.</p>
                    @if ($errors->hasAny(['quote', 'title', 'first_year', 'renewal', 'scope', 'valid_until']))
                        <x-ui.alert class="mt-3" variant="problem" title="Check quotation details">
                            {{ $errors->first('quote') ?: $errors->first() }}
                        </x-ui.alert>
                    @endif
                    <form method="POST" action="{{ route('admin.leads.quotes.store', $lead) }}" class="mt-4 grid gap-3">
                        @csrf
                        <x-ui.field label="Quotation title" for="quote-title">
                            <x-ui.input id="quote-title" name="title" :value="old('title', $lead->package_snapshot['name'] ?? $lead->service?->name)" required />
                        </x-ui.field>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <x-ui.field label="Initial total (USD)" for="quote-first">
                                <x-ui.input id="quote-first" name="first_year" type="number" min="0" step="0.01" :value="old('first_year', isset($lead->package_snapshot['first_year_cents']) ? $lead->package_snapshot['first_year_cents'] / 100 : '')" required />
                            </x-ui.field>
                            <x-ui.field label="Annual renewal (USD)" for="quote-renewal">
                                <x-ui.input id="quote-renewal" name="renewal" type="number" min="0" step="0.01" :value="old('renewal', isset($lead->package_snapshot['renewal_cents']) ? $lead->package_snapshot['renewal_cents'] / 100 : '')" />
                            </x-ui.field>
                            <x-ui.field label="Valid through" for="quote-valid">
                                <x-ui.input id="quote-valid" name="valid_until" type="date" :value="old('valid_until')" required />
                            </x-ui.field>
                        </div>
                        <x-ui.field label="Itemised scope and terms" for="quote-scope" hint="Specify professional fees, authority charges, exclusions and payment terms.">
                            <x-ui.textarea id="quote-scope" name="scope" maxlength="5000" required>{{ old('scope') }}</x-ui.textarea>
                        </x-ui.field>
                        <x-admin.document-layout-picker name="print_layout" id-prefix="online-quote" :selected="old('print_layout', 'classic')" />
                        <x-ui.button type="submit" class="self-start">Issue written quotation</x-ui.button>
                    </form>
                @endunless
            </x-ui.card>

            @if ($lead->consent_at)
                <x-ui.alert variant="success" :title="__('Consent recorded')">
                    {{ __('Given :date.', ['date' => $lead->consent_at->format('j M Y, H:i')]) }}
                </x-ui.alert>
            @else
                <x-ui.alert variant="attention" :title="__('No consent recorded')">
                    {{ __('This request predates consent capture. Confirm before contacting.') }}
                </x-ui.alert>
            @endif

            <x-ui.card>
                <h2 class="card-title">{{ __('Optional email updates') }}</h2>
                @if ($requestEvent = $lead->marketingConsentEvents->firstWhere('action', 'requested'))
                    <p class="card-body mt-3">
                        {{ __('Requested through :source on :date (wording :version).', [
                            'source' => str_replace('_', ' ', $requestEvent->source),
                            'date' => $requestEvent->occurred_at->format('j M Y, H:i'),
                            'version' => $requestEvent->policy_version,
                        ]) }}
                    </p>
                    <p class="card-meta mt-2">
                        @if ($marketingSubscription?->isActive())
                            {{ __('Email permission confirmed') }}
                        @elseif ($marketingSubscription?->revoked_at)
                            {{ __('Unsubscribed — do not send marketing email') }}
                        @else
                            {{ __('Awaiting email confirmation — do not send marketing email') }}
                        @endif
                    </p>
                @else
                    <p class="card-body mt-3">{{ __('No marketing opt-in was requested on this enquiry.') }}</p>
                @endif
            </x-ui.card>
        </div>

        <aside class="flex flex-col gap-4">
            <x-ui.card class="elev-md">
                <h2 class="card-title">{{ __('Manage') }}</h2>

                <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="mt-4 flex flex-col gap-5">
                    @csrf
                    @method('PATCH')

                    <x-ui.field :label="__('Status')" for="status">
                        <x-ui.select id="status" name="status">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $lead->status->value) === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field :label="__('Assigned to')" for="assigned_to">
                        <x-ui.select id="assigned_to" name="assigned_to">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($assignees as $assignee)
                                <option value="{{ $assignee->id }}" @selected(old('assigned_to', $lead->assigned_to) == $assignee->id)>
                                    {{ $assignee->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field :label="__('Internal notes')" for="internal_notes"
                        hint="{{ __('Never shown to the client.') }}">
                        <x-ui.textarea id="internal_notes" name="internal_notes">{{ old('internal_notes', $lead->internal_notes) }}</x-ui.textarea>
                    </x-ui.field>

                    <x-ui.button type="submit" class="btn-block">{{ __('Save') }}</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card>
                <h2 class="card-title">{{ __('Reply') }}</h2>
                @php
                    $emailConversation = $lead->inboxConversations->firstWhere('channel', 'email');
                    $whatsappConversation = $lead->inboxConversations->firstWhere('channel', 'whatsapp');
                    $inboxEmailUrl = $emailConversation
                        ? route('admin.inbox.show', $emailConversation)
                        : route('admin.inbox.index', [
                            'compose' => 'email',
                            'to_email' => $lead->email,
                            'to_name' => $lead->name,
                            'subject' => 'Your ITM Business Solutions request '.$lead->reference,
                        ]);
                    $inboxWhatsappUrl = $whatsappConversation
                        ? route('admin.inbox.show', $whatsappConversation)
                        : route('admin.inbox.index', [
                            'compose' => 'whatsapp',
                            'to_phone' => $lead->phone,
                            'to_name' => $lead->name,
                        ]);
                @endphp
                <div class="mt-3 flex flex-col gap-2">
                    <x-ui.button variant="primary" icon="envelope-simple" :href="$inboxEmailUrl">
                        {{ $emailConversation ? __('Reply by Email in Inbox') : __('Email client in Inbox') }}
                    </x-ui.button>
                    @if ($lead->phone)
                        <x-ui.button variant="secondary" icon="whatsapp-logo" :href="$inboxWhatsappUrl">
                            {{ $whatsappConversation ? __('Reply on WhatsApp in Inbox') : __('WhatsApp template in Inbox') }}
                        </x-ui.button>
                        <x-ui.button variant="whatsapp" icon="whatsapp-logo"
                            href="https://wa.me/{{ preg_replace('/\D/', '', $lead->phone) }}?text={{ rawurlencode('Hello '.$lead->name.', regarding your ITM Business Solutions request '.$lead->reference.':') }}"
                            target="_blank"
                            rel="noopener">
                            {{ __('Open WhatsApp Web') }}
                        </x-ui.button>
                        @if ($reviewWhatsappUrl = \App\Support\WhatsAppLink::reviewRequestForLead($lead))
                            <x-ui.button variant="secondary" icon="star"
                                :href="$reviewWhatsappUrl"
                                target="_blank"
                                rel="noopener">
                                {{ __('Request Google Review on WhatsApp') }}
                            </x-ui.button>
                        @endif
                    @endif
                </div>
                @if (! $lead->first_responded_at)
                    <form method="POST" action="{{ route('admin.leads.response', $lead) }}" class="mt-5">
                        @csrf
                        <p class="card-meta mb-3">{{ __('After you have personally replied, record the first human response here. Opening email or WhatsApp alone does not count.') }}</p>
                        <x-ui.button type="submit" variant="secondary" class="btn-block">{{ __('Record first response') }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>

            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}"
                onsubmit="return confirm('{{ __('Delete this lead permanently?') }}')">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="quiet" class="btn-block">{{ __('Delete lead') }}</x-ui.button>
            </form>
        </aside>
    </div>
</x-layouts::admin>
