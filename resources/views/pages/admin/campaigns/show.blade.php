@php
    $statusBadge = fn (string $status): array => match ($status) {
        'replied' => ['success', __('Replied')],
        'converted' => ['success', __('Lead created')],
        'in_sequence' => ['info', __('In sequence')],
        'drafted' => ['info', __('Draft ready')],
        'needs_review' => ['attention', __('Needs review')],
        'unsubscribed' => ['problem', __('Unsubscribed')],
        'bounced' => ['problem', __('Bounced')],
        default => ['neutral', __('New')],
    };

    $campaignBadge = match ($campaign->status) {
        'active' => 'success',
        'paused' => 'attention',
        default => 'neutral',
    };
@endphp

<x-layouts::admin :title="$campaign->name.' · '.__('Campaign')">
    <x-admin.header :title="$campaign->name" :back="route('admin.campaigns.index')" :back-label="__('Campaigns')">
        <x-ui.badge :variant="$campaignBadge">{{ ucfirst($campaign->status) }}</x-ui.badge>

        <form method="POST" action="{{ route('admin.campaigns.status', $campaign) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $campaign->status === 'active' ? 'paused' : 'active' }}">
            <x-ui.button type="submit" variant="secondary">
                {{ $campaign->status === 'active' ? __('Pause campaign') : __('Activate campaign') }}
            </x-ui.button>
        </form>

        @if ($stats['ready_to_send'] > 0)
            <form
                method="POST"
                action="{{ route('admin.campaigns.send-all', $campaign) }}"
                onsubmit="return confirm('{{ __('Send up to :count ready outreach email(s) from :from now? Every email is logged in /admin/inbox and includes a 1-click unsubscribe link.', ['count' => min($stats['ready_to_send'], max(0, $campaign->daily_limit - $stats['sent_today'])), 'from' => $senderAddress]) }}')"
            >
                @csrf
                <x-ui.button type="submit" icon="paper-plane-tilt">
                    {{ __('Send all ready emails (:count)', ['count' => $stats['ready_to_send']]) }}
                </x-ui.button>
            </form>
        @endif

        @if ($campaign->public_published)
            <x-ui.button variant="quiet" href="{{ route('solutions.show', $campaign) }}" target="_blank" rel="noopener" icon="arrow-square-out">
                {{ __('Public landing page') }}
            </x-ui.button>
        @endif
    </x-admin.header>

    {{-- Campaign funnel KPI bar --}}
    <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Prospects') }}</p>
            <p class="mt-1 text-h3 font-semibold text-navy">{{ $stats['total'] }}</p>
        </x-ui.card>
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('With email') }}</p>
            <p class="mt-1 text-h3 font-semibold text-navy">{{ $stats['with_email'] }}</p>
        </x-ui.card>
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Custom drafts') }}</p>
            <p class="mt-1 text-h3 font-semibold text-teal">{{ $stats['with_draft'] }}</p>
        </x-ui.card>
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Sent today / cap') }}</p>
            <p class="mt-1 text-h3 font-semibold text-navy">{{ $stats['sent_today'] }} <span class="text-xs font-normal text-muted">/ {{ $campaign->daily_limit }}</span></p>
        </x-ui.card>
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Replied') }}</p>
            <p class="mt-1 text-h3 font-semibold text-emerald-700 dark:text-emerald-300">{{ $stats['replied'] }}</p>
        </x-ui.card>
        <x-ui.card class="p-3.5!">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Converted leads') }}</p>
            <p class="mt-1 text-h3 font-semibold text-navy">{{ $stats['converted'] }}</p>
        </x-ui.card>
    </div>

    {{-- 4-tab navigation --}}
    <nav class="mt-6 flex flex-wrap gap-2 border-b border-line pb-3" aria-label="{{ __('Campaign sections') }}">
        @foreach ([
            'prospects' => ['label' => __('Prospects (:count)', ['count' => $stats['total']]), 'icon' => 'buildings'],
            'workbench' => ['label' => __('Draft & Send Workbench'), 'icon' => 'paper-plane-tilt'],
            'sequence' => ['label' => __('3-Step Sequence'), 'icon' => 'git-branch'],
            'settings' => ['label' => __('Settings & Public Page'), 'icon' => 'sliders'],
        ] as $key => $meta)
            <a
                href="{{ route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => $key]) }}"
                @class([
                    'inline-flex items-center gap-2 rounded-control px-3.5 py-2 text-meta font-semibold no-underline transition-colors',
                    'bg-teal text-white' => $tab === $key,
                    'border border-line bg-white text-navy hover:border-teal hover:text-teal dark:bg-white/6 dark:text-white' => $tab !== $key,
                ])
                @if ($tab === $key) aria-current="page" @endif
            >
                <x-ui.icon :name="$meta['icon']" size="16px" />
                <span>{{ $meta['label'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB 1: PROSPECTS (COMPANIES & DECISION MAKERS + CSV IMPORT/EXPORT)
    ═══════════════════════════════════════════════════════════════════════ --}}
    @if ($tab === 'prospects')
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.campaigns.show', $campaign) }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="prospects">
                <x-ui.input name="q" type="search" :value="$search" placeholder="{{ __('Search company, person, email…') }}" class="min-h-10! w-64 text-meta!" />
                <x-ui.select name="status" class="min-h-10! w-44 text-meta!">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['new' => 'New', 'drafted' => 'Draft ready', 'in_sequence' => 'In sequence', 'replied' => 'Replied', 'converted' => 'Converted', 'needs_review' => 'Needs review', 'unsubscribed' => 'Unsubscribed'] as $sVal => $sLabel)
                        <option value="{{ $sVal }}" @selected($statusFilter === $sVal)>{{ __($sLabel) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="submit" variant="secondary" class="min-h-10 px-3.5 py-1.5 text-meta">{{ __('Filter') }}</x-ui.button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                @if ($stats['needs_enrichment'] > 0)
                    <form method="POST" action="{{ route('admin.campaigns.enrich-all', $campaign) }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" icon="globe" class="min-h-10 px-3.5 py-1.5 text-meta">
                            {{ __('Enrich missing emails (:count)', ['count' => $stats['needs_enrichment']]) }}
                        </x-ui.button>
                    </form>
                @endif
                <x-ui.button variant="quiet" href="{{ route('admin.campaigns.prospects.export', $campaign) }}" icon="download-simple" class="min-h-10 px-3.5 py-1.5 text-meta">
                    {{ __('Export CSV') }}
                </x-ui.button>
            </div>
        </div>

        {{-- Add Prospect & CSV Import Collapsible Panel --}}
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <x-ui.card>
                <details>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 font-semibold text-navy">
                        <span class="inline-flex items-center gap-2">
                            <x-ui.icon name="user-plus" size="16px" class="text-teal" />
                            {{ __('Add prospect company / contact') }}
                        </span>
                        <x-ui.icon name="caret-down" size="14px" class="text-muted" />
                    </summary>

                    <form method="POST" action="{{ route('admin.campaigns.prospects.store', $campaign) }}" class="mt-4 grid gap-3 border-t border-line-soft pt-4 sm:grid-cols-2">
                        @csrf
                        <x-ui.field :label="__('Company name')" for="p_company">
                            <x-ui.input id="p_company" name="company_name" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Domain')" for="p_domain">
                            <x-ui.input id="p_domain" name="domain" placeholder="company.co.zw" />
                        </x-ui.field>
                        <x-ui.field :label="__('Decision maker name')" for="p_contact">
                            <x-ui.input id="p_contact" name="contact_name" placeholder="e.g. Tendai Moyo" />
                        </x-ui.field>
                        <x-ui.field :label="__('Job title')" for="p_title">
                            <x-ui.input id="p_title" name="job_title" placeholder="e.g. Managing Director" />
                        </x-ui.field>
                        <x-ui.field :label="__('Email')" for="p_email">
                            <x-ui.input id="p_email" name="email" type="email" />
                        </x-ui.field>
                        <x-ui.field :label="__('WhatsApp / Phone')" for="p_phone">
                            <x-ui.input id="p_phone" name="phone" placeholder="+263775..." />
                        </x-ui.field>
                        <x-ui.field :label="__('City / Location')" for="p_location">
                            <x-ui.input id="p_location" name="location" value="Harare, ZW" />
                        </x-ui.field>
                        <x-ui.field :label="__('LinkedIn URL')" for="p_linkedin">
                            <x-ui.input id="p_linkedin" name="linkedin_url" type="url" placeholder="https://linkedin.com/in/..." />
                        </x-ui.field>
                        <div class="sm:col-span-2 flex justify-end">
                            <x-ui.button type="submit" class="min-h-9.5 px-4 py-1.5 text-xs">{{ __('Save prospect') }}</x-ui.button>
                        </div>
                    </form>
                </details>
            </x-ui.card>

            <x-ui.card>
                <details>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 font-semibold text-navy">
                        <span class="inline-flex items-center gap-2">
                            <x-ui.icon name="upload-simple" size="16px" class="text-teal" />
                            {{ __('Bulk import prospects (CSV)') }}
                        </span>
                        <x-ui.icon name="caret-down" size="14px" class="text-muted" />
                    </summary>

                    <form method="POST" action="{{ route('admin.campaigns.prospects.import', $campaign) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-line-soft pt-4">
                        @csrf
                        <p class="text-xs text-muted">
                            {{ __('CSV headers supported: company_name, domain, location, contact_name, job_title, email, phone, linkedin_url, description. Existing duplicates are skipped safely.') }}
                        </p>
                        <input type="file" name="csv_file" accept=".csv,.txt" required class="input text-xs!" />
                        <div class="flex justify-end">
                            <x-ui.button type="submit" variant="secondary" class="min-h-9.5 px-4 py-1.5 text-xs">{{ __('Import CSV') }}</x-ui.button>
                        </div>
                    </form>
                </details>
            </x-ui.card>
        </div>

        <x-ui.table class="mt-5" :caption="__('Campaign prospects')">
            <thead>
                <tr>
                    <th scope="col">{{ __('Company') }}</th>
                    <th scope="col">{{ __('Decision Maker') }}</th>
                    <th scope="col">{{ __('Contact') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    <th scope="col" class="text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prospects as $prospect)
                    @php [$bVar, $bLabel] = $statusBadge($prospect->status); @endphp
                    <tr>
                        <th scope="row" class="font-normal">
                            <p class="font-semibold text-navy">{{ $prospect->company_name }}</p>
                            <p class="mt-0.5 text-xs text-muted">
                                @if ($prospect->domain)
                                    <a href="{{ $prospect->website_url ?: 'https://'.$prospect->domain }}" target="_blank" rel="noopener" class="font-mono text-teal hover:underline">{{ $prospect->domain }}</a> ·
                                @endif
                                {{ $prospect->location ?: 'Zimbabwe' }}
                                @if ($prospect->company_size)
                                    · {{ $prospect->company_size }} staff
                                @endif
                            </p>
                        </th>
                        <td>
                            <p class="text-meta font-medium text-navy">
                                {{ $prospect->contact_name ?: '—' }}
                                @if ($prospect->linkedin_url)
                                    <a href="{{ $prospect->linkedin_url }}" target="_blank" rel="noopener" class="ms-1 inline-flex items-center text-xs text-teal hover:underline" title="{{ __('View LinkedIn profile') }}">
                                        <x-ui.icon name="linkedin-logo" size="14px" />
                                    </a>
                                @endif
                            </p>
                            @if ($prospect->job_title)
                                <p class="text-xs text-muted">{{ $prospect->job_title }}</p>
                            @endif
                        </td>
                        <td class="text-xs">
                            @if ($prospect->email)
                                <p class="font-mono text-navy">{{ $prospect->email }}</p>
                            @endif
                            @if ($prospect->phone)
                                <p class="font-mono text-muted">{{ $prospect->phone }}</p>
                            @endif
                            @if (! $prospect->email && ! $prospect->phone)
                                <span class="text-muted">{{ __('No email/phone yet') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                <x-ui.badge :variant="$bVar">{{ $bLabel }}</x-ui.badge>
                                @if ($prospect->current_step > 0)
                                    <x-ui.badge variant="neutral">{{ __('Step :n', ['n' => $prospect->current_step]) }}</x-ui.badge>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <x-ui.button href="{{ route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id]) }}" variant="secondary" class="min-h-8.5 px-2.5 py-1 text-xs">
                                    {{ $prospect->custom_body ? __('Review draft') : __('Draft') }}
                                </x-ui.button>

                                @if ($prospect->domain && ! $prospect->company_description)
                                    <form method="POST" action="{{ route('admin.campaigns.prospects.enrich', [$campaign, $prospect]) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="quiet" class="min-h-8.5 px-2.5 py-1 text-xs">
                                            {{ __('Enrich') }}
                                        </x-ui.button>
                                    </form>
                                @endif

                                @if ($prospect->canBeMessaged() && $prospect->email)
                                    <form method="POST" action="{{ route('admin.campaigns.prospects.enroll', [$campaign, $prospect]) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="quiet" class="min-h-8.5 px-2.5 py-1 text-xs">
                                            {{ __('Queue') }}
                                        </x-ui.button>
                                    </form>
                                @endif

                                @if ($prospect->lead_id)
                                    <x-ui.button href="{{ route('admin.leads.show', $prospect->lead_id) }}" variant="quiet" class="min-h-8.5 px-2.5 py-1 text-xs">
                                        {{ __('View lead') }}
                                    </x-ui.button>
                                @else
                                    <form method="POST" action="{{ route('admin.campaigns.prospects.convert-lead', [$campaign, $prospect]) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="quiet" class="min-h-8.5 px-2.5 py-1 text-xs">
                                            {{ __('Convert to lead') }}
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-meta text-muted">
                            {{ __('No prospects in this campaign yet. Add one above or import a CSV.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB 2: SPLIT-PANE DRAFT & SEND WORKBENCH (EXPLEE STEP 6 + WHATSAPP)
    ═══════════════════════════════════════════════════════════════════════ --}}
    @elseif ($tab === 'workbench')
        @if (! $selectedProspect)
            <x-ui.card class="mt-6 text-center">
                <p class="card-body">{{ __('Add at least one prospect to start drafting personalized outreach emails and WhatsApp templates.') }}</p>
            </x-ui.card>
        @else
            <div class="mt-6 grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)]">
                {{-- Left Rail: Prospect Queue --}}
                <x-ui.card class="max-h-180 overflow-y-auto p-2!">
                    <p class="px-2.5 py-1.5 text-[11px] font-semibold uppercase tracking-widest text-muted">
                        {{ __('Prospects (:count)', ['count' => $prospects->count()]) }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($prospects as $item)
                            @php
                                $active = $item->id === $selectedProspect->id;
                                [$itemBadge, $itemLabel] = $statusBadge($item->status);
                            @endphp
                            <a
                                href="{{ route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $item->id]) }}"
                                @class([
                                    'block rounded-control border px-3 py-2.5 no-underline transition-colors',
                                    'border-teal bg-teal-100/40 dark:bg-teal/15' => $active,
                                    'border-transparent hover:bg-page dark:hover:bg-white/6' => ! $active,
                                ])
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate text-meta font-semibold text-navy">{{ $item->displayName() }}</span>
                                    <span class="shrink-0 text-[10px] font-semibold uppercase text-teal">{{ $itemLabel }}</span>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $item->company_name }}</p>
                                <p class="mt-0.5 truncate font-mono text-[11px] text-muted">
                                    {{ $item->email ?: ($item->phone ?: __('No email/phone')) }}
                                </p>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- Right Pane: Personalized Draft Editor + Send Email / Send WhatsApp --}}
                <div class="flex flex-col gap-4">
                    <x-ui.card>
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-soft pb-4">
                            <div>
                                <h2 class="text-h3 font-semibold text-navy">{{ $selectedProspect->displayName() }}</h2>
                                <p class="mt-0.5 text-meta text-muted">
                                    {{ $selectedProspect->job_title ? $selectedProspect->job_title.' · ' : '' }}{{ $selectedProspect->company_name }}
                                    @if ($selectedProspect->location)
                                        · {{ $selectedProspect->location }}
                                    @endif
                                </p>
                                @if ($selectedProspect->company_description)
                                    <p class="mt-2 max-w-[68ch] text-xs text-muted">{{ $selectedProspect->company_description }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($selectedProspect->linkedin_url)
                                    <x-ui.button href="{{ $selectedProspect->linkedin_url }}" target="_blank" rel="noopener" variant="quiet" icon="linkedin-logo" class="min-h-9 px-3 py-1.5 text-xs">
                                        {{ __('LinkedIn') }}
                                    </x-ui.button>
                                @endif

                                @if ($selectedProspect->domain)
                                    <form method="POST" action="{{ route('admin.campaigns.prospects.enrich', [$campaign, $selectedProspect]) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="quiet" icon="globe" class="min-h-9 px-3 py-1.5 text-xs">
                                            {{ __('Enrich website') }}
                                        </x-ui.button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.campaigns.prospects.generate-draft', [$campaign, $selectedProspect]) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="secondary" icon="sparkle" class="min-h-9 px-3 py-1.5 text-xs">
                                        {{ $hasGeminiAi ? __('Generate AI draft') : __('Generate tailored draft') }}
                                    </x-ui.button>
                                </form>

                                @if ($selectedProspect->lead_id)
                                    <x-ui.button href="{{ route('admin.leads.show', $selectedProspect->lead_id) }}" variant="quiet" class="min-h-9 px-3 py-1.5 text-xs">
                                        {{ __('Open ITM Lead') }}
                                    </x-ui.button>
                                @else
                                    <form method="POST" action="{{ route('admin.campaigns.prospects.convert-lead', [$campaign, $selectedProspect]) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="quiet" class="min-h-9 px-3 py-1.5 text-xs">
                                            {{ __('Convert to Lead') }}
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if ($selectedProspect->isOptedOut())
                            <x-ui.alert variant="problem" class="mt-4" :title="__('Prospect unsubscribed')">
                                {{ __('This contact opted out of outreach. Sending is disabled.') }}
                            </x-ui.alert>
                        @endif

                        {{-- Email Draft & Send Form --}}
                        <form
                            method="POST"
                            action="{{ route('admin.campaigns.prospects.draft', [$campaign, $selectedProspect]) }}"
                            class="mt-4 space-y-4"
                            x-data="{
                                insertLink(text) {
                                    const el = this.$refs.draftBody;
                                    if (!el) return;
                                    el.value = el.value.trim() ? el.value.trimEnd() + '\n\n' + text : text;
                                    el.focus();
                                }
                            }"
                        >
                            @csrf
                            @method('PUT')

                            <div class="grid gap-3 sm:grid-cols-3">
                                <x-ui.field :label="__('Recipient email')" for="wb_email">
                                    <x-ui.input id="wb_email" name="email" type="email" :value="old('email', $selectedProspect->email)" placeholder="director@company.co.zw" />
                                </x-ui.field>
                                <x-ui.field :label="__('Contact name')" for="wb_name">
                                    <x-ui.input id="wb_name" name="contact_name" :value="old('contact_name', $selectedProspect->contact_name)" />
                                </x-ui.field>
                                <x-ui.field :label="__('WhatsApp phone')" for="wb_phone">
                                    <x-ui.input id="wb_phone" name="phone" :value="old('phone', $selectedProspect->phone)" placeholder="+263775..." />
                                </x-ui.field>
                            </div>

                            <x-ui.field :label="__('Email subject')" for="wb_subject">
                                <x-ui.input id="wb_subject" name="custom_subject" :value="old('custom_subject', $draftSubject)" required />
                            </x-ui.field>

                            <div>
                                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                    <label for="wb_body" class="field-label">{{ __('Personalized email body') }}</label>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" @click="insertLink(@js('Book a consultation slot here: '.route('consultations.index')))" class="rounded-control border border-line px-2 py-0.5 text-[11px] font-semibold text-navy hover:border-teal hover:text-teal">
                                            + {{ __('Booking link') }}
                                        </button>
                                        <button type="button" @click="insertLink(@js('Request a written quotation here: '.route('quote.create')))" class="rounded-control border border-line px-2 py-0.5 text-[11px] font-semibold text-navy hover:border-teal hover:text-teal">
                                            + {{ __('Quote link') }}
                                        </button>
                                        <button type="button" @click="insertLink(@js('Free Zimbabwe compliance & cost tools: '.route('tools.index')))" class="rounded-control border border-line px-2 py-0.5 text-[11px] font-semibold text-navy hover:border-teal hover:text-teal">
                                            + {{ __('Tools link') }}
                                        </button>
                                    </div>
                                </div>
                                <x-ui.textarea id="wb_body" x-ref="draftBody" name="custom_body" rows="10" required>{{ old('custom_body', $draftBody) }}</x-ui.textarea>
                                <p class="mt-1 text-xs text-muted">
                                    {{ __('A 1-click unsubscribe footer is appended automatically on send, and every sent email is logged in /admin/inbox so replies stop follow-ups automatically.') }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line-soft pt-4">
                                <x-ui.button type="submit" variant="secondary">
                                    {{ __('Save draft') }}
                                </x-ui.button>

                                @unless ($selectedProspect->isOptedOut())
                                    <x-ui.button
                                        type="submit"
                                        formaction="{{ route('admin.campaigns.prospects.send-email', [$campaign, $selectedProspect]) }}"
                                        formmethod="POST"
                                        icon="paper-plane-tilt"
                                    >
                                        {{ __('Send Email Now') }}
                                    </x-ui.button>
                                @endunless
                            </div>
                        </form>
                    </x-ui.card>

                    {{-- WhatsApp Template Outreach Card --}}
                    @if ($whatsappTemplates->isNotEmpty() && ! $selectedProspect->isOptedOut())
                        <x-ui.card>
                            <h3 class="card-title flex items-center gap-2">
                                <x-ui.icon name="whatsapp-logo" size="18px" class="text-emerald-600" />
                                {{ __('Or reach out via WhatsApp Template') }}
                            </h3>
                            <p class="card-body mt-1">{{ __('Send a Meta-approved WhatsApp template directly to this prospect. Replies land in /admin/inbox and open the 24-hour chat window.') }}</p>

                            <form method="POST" action="{{ route('admin.campaigns.prospects.send-whatsapp', [$campaign, $selectedProspect]) }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                                @csrf
                                <x-ui.field :label="__('WhatsApp number')" for="wb_wa_phone">
                                    <x-ui.input id="wb_wa_phone" name="phone" :value="$selectedProspect->phone" placeholder="+263775..." required />
                                </x-ui.field>
                                <x-ui.field :label="__('Approved template')" for="wb_wa_tpl" class="sm:col-span-2">
                                    <x-ui.select id="wb_wa_tpl" name="whatsapp_template_id" required>
                                        @foreach ($whatsappTemplates as $tpl)
                                            <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->language }}) · {{ $tpl->category }}</option>
                                        @endforeach
                                    </x-ui.select>
                                </x-ui.field>
                                <div class="sm:col-span-3 flex justify-end">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-control bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                                        <x-ui.icon name="whatsapp-logo" size="15px" />
                                        {{ __('Send WhatsApp Template') }}
                                    </button>
                                </div>
                            </form>
                        </x-ui.card>
                    @endif
                </div>
            </div>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB 3: 3-STEP AUTOMATED SEQUENCE EDITOR
    ═══════════════════════════════════════════════════════════════════════ --}}
    @elseif ($tab === 'sequence')
        <x-ui.card class="mt-6">
            <h2 class="card-title">{{ __('Automated 3-step follow-up sequence') }}</h2>
            <p class="card-body mt-1">
                {{ __('Available merge fields:') }}
                <code class="text-xs">@{{first_name}}</code>,
                <code class="text-xs">@{{company_name}}</code>,
                <code class="text-xs">@{{location}}</code>,
                <code class="text-xs">@{{offer_pitch}}</code>,
                <code class="text-xs">@{{sender_name}}</code>,
                <code class="text-xs">@{{consultations_url}}</code>,
                <code class="text-xs">@{{quote_url}}</code>,
                <code class="text-xs">@{{tools_url}}</code>.
                {{ __('Step 1 automatically uses any custom draft saved in the workbench.') }}
            </p>

            <form method="POST" action="{{ route('admin.campaigns.steps.update', $campaign) }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                @foreach ($steps as $i => $step)
                    <div class="rounded-card border border-line bg-page/60 p-4 dark:bg-white/4">
                        <input type="hidden" name="steps[{{ $i }}][step_number]" value="{{ $step->step_number }}">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-meta font-semibold text-navy">{{ __('Step :n', ['n' => $step->step_number]) }}</h3>
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-navy">
                                <input type="checkbox" name="steps[{{ $i }}][is_active]" value="1" @checked($step->is_active)>
                                {{ __('Active') }}
                            </label>
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <x-ui.field :label="__('Delay after previous step (days)')" for="step_delay_{{ $i }}">
                                <x-ui.input id="step_delay_{{ $i }}" name="steps[{{ $i }}][delay_days]" type="number" min="0" max="90" :value="$step->delay_days" required />
                            </x-ui.field>
                            <x-ui.field :label="__('Channel')" for="step_channel_{{ $i }}">
                                <x-ui.select id="step_channel_{{ $i }}" name="steps[{{ $i }}][channel]">
                                    <option value="email" @selected($step->channel === 'email')>{{ __('Email') }}</option>
                                    <option value="whatsapp_template" @selected($step->channel === 'whatsapp_template')>{{ __('WhatsApp Template') }}</option>
                                </x-ui.select>
                            </x-ui.field>
                            <x-ui.field :label="__('WhatsApp template name (if WA)')" for="step_wa_{{ $i }}">
                                <x-ui.input id="step_wa_{{ $i }}" name="steps[{{ $i }}][whatsapp_template_name]" :value="$step->whatsapp_template_name" placeholder="hello_world" />
                            </x-ui.field>
                        </div>

                        <div class="mt-3 space-y-3">
                            <x-ui.field :label="__('Email subject template')" for="step_subj_{{ $i }}">
                                <x-ui.input id="step_subj_{{ $i }}" name="steps[{{ $i }}][subject_template]" :value="$step->subject_template" />
                            </x-ui.field>
                            <x-ui.field :label="__('Body template')" for="step_body_{{ $i }}">
                                <x-ui.textarea id="step_body_{{ $i }}" name="steps[{{ $i }}][body_template]" rows="5" required>{{ $step->body_template }}</x-ui.textarea>
                            </x-ui.field>
                        </div>
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <x-ui.button type="submit">{{ __('Save sequence steps') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @if ($recentLogs->isNotEmpty())
            <x-ui.card class="mt-6">
                <h2 class="card-title">{{ __('Recent outreach activity') }}</h2>
                <div class="mt-3 divide-y divide-line-soft text-meta">
                    @foreach ($recentLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div>
                                <span class="font-semibold text-navy">{{ $log->prospect?->displayName() }}</span>
                                <span class="text-muted">· Step {{ $log->step_number }} ({{ ucfirst($log->channel) }})</span>
                                @if ($log->subject)
                                    <span class="text-xs text-muted">· {{ $log->subject }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <x-ui.badge :variant="$log->status === 'sent' ? 'success' : 'problem'">{{ ucfirst($log->status) }}</x-ui.badge>
                                <span class="text-muted">{{ $log->sent_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB 4: CAMPAIGN SETTINGS & PUBLIC ICP LANDING PAGE COPY
    ═══════════════════════════════════════════════════════════════════════ --}}
    @else
        <form method="POST" action="{{ route('admin.campaigns.update', $campaign) }}" class="mt-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-4">
                <x-ui.card>
                    <h2 class="card-title">{{ __('ICP positioning & outreach settings') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Campaign name')" for="set_name" class="sm:col-span-2">
                            <x-ui.input id="set_name" name="name" :value="old('name', $campaign->name)" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Sender display name')" for="set_sender">
                            <x-ui.input id="set_sender" name="sender_name" :value="old('sender_name', $campaign->sender_name)" />
                        </x-ui.field>
                        <x-ui.field :label="__('Daily send cap')" for="set_limit">
                            <x-ui.input id="set_limit" name="daily_limit" type="number" min="1" max="500" :value="old('daily_limit', $campaign->daily_limit)" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Offer pitch')" for="set_offer" class="sm:col-span-2">
                            <x-ui.textarea id="set_offer" name="offer_pitch" rows="3" required>{{ old('offer_pitch', $campaign->offer_pitch) }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field :label="__('Prospect pain point')" for="set_pain" class="sm:col-span-2">
                            <x-ui.textarea id="set_pain" name="pain_point" rows="3" required>{{ old('pain_point', $campaign->pain_point) }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field :label="__('Targeting criteria (one per line)')" for="set_criteria">
                            <x-ui.textarea id="set_criteria" name="targeting_criteria_text" rows="4">{{ old('targeting_criteria_text', implode("\n", $campaign->targeting_criteria ?? [])) }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field :label="__('Target keywords (one per line)')" for="set_keywords">
                            <x-ui.textarea id="set_keywords" name="keywords_text" rows="4">{{ old('keywords_text', implode("\n", $campaign->keywords ?? [])) }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="card-title">{{ __('Public ICP landing page (/solutions/:slug)', ['slug' => $campaign->slug]) }}</h2>
                        <a href="{{ route('solutions.show', $campaign) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-teal hover:underline">{{ __('Preview') }} &rarr;</a>
                    </div>
                    <div class="mt-4 space-y-4">
                        <x-ui.field :label="__('Page headline')" for="pub_headline">
                            <x-ui.input id="pub_headline" name="public_headline" :value="old('public_headline', $campaign->public_headline)" />
                        </x-ui.field>
                        <x-ui.field :label="__('Hero lead copy')" for="pub_lead">
                            <x-ui.textarea id="pub_lead" name="public_lead" rows="3">{{ old('public_lead', $campaign->public_lead) }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field :label="__('AEO quick answer')" for="pub_qa">
                            <x-ui.textarea id="pub_qa" name="public_quick_answer" rows="3">{{ old('public_quick_answer', $campaign->public_quick_answer) }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field :label="__('Primary button label')" for="pub_cta">
                            <x-ui.input id="pub_cta" name="public_cta_label" :value="old('public_cta_label', $campaign->public_cta_label)" />
                        </x-ui.field>

                        <div>
                            <p class="field-label mb-2">{{ __('Matched ITM services shown on this landing page') }}</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($services as $service)
                                    <x-ui.choice type="checkbox" name="related_services[]" :value="$service->slug" :checked="in_array($service->slug, $campaign->related_services ?? [], true)">
                                        {{ $service->name }}
                                    </x-ui.choice>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-ui.card>
            </div>

            <aside class="flex flex-col gap-4">
                <x-ui.card class="elev-md">
                    <h2 class="card-title">{{ __('Campaign controls') }}</h2>
                    <div class="mt-4 space-y-4">
                        <x-ui.field :label="__('Status')" for="set_status">
                            <x-ui.select id="set_status" name="status">
                                <option value="draft" @selected($campaign->status === 'draft')>{{ __('Draft') }}</option>
                                <option value="active" @selected($campaign->status === 'active')>{{ __('Active') }}</option>
                                <option value="paused" @selected($campaign->status === 'paused')>{{ __('Paused') }}</option>
                            </x-ui.select>
                        </x-ui.field>
                        <x-ui.field :label="__('Channels')" for="set_channel">
                            <x-ui.select id="set_channel" name="channel">
                                <option value="both" @selected($campaign->channel === 'both')>{{ __('Email + WhatsApp') }}</option>
                                <option value="email" @selected($campaign->channel === 'email')>{{ __('Email only') }}</option>
                                <option value="whatsapp" @selected($campaign->channel === 'whatsapp')>{{ __('WhatsApp only') }}</option>
                            </x-ui.select>
                        </x-ui.field>
                        <x-ui.choice type="checkbox" name="public_published" value="1" :checked="(bool) old('public_published', $campaign->public_published)">
                            {{ __('Publish /solutions/:slug publicly', ['slug' => $campaign->slug]) }}
                        </x-ui.choice>
                        <x-ui.button type="submit" class="btn-block">{{ __('Save settings') }}</x-ui.button>
                    </div>
                </x-ui.card>
            </aside>
        </form>
    @endif
</x-layouts::admin>
