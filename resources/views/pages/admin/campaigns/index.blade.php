<x-layouts::admin :title="__('Outbound GTM Campaigns')">
    <x-admin.header :title="__('Outbound GTM Campaigns')">
        <form method="POST" action="{{ route('admin.campaigns.run-due') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="play">
                {{ __('Run due follow-ups') }}
            </x-ui.button>
        </form>
        <x-ui.button variant="quiet" href="{{ route('admin.integrations.index') }}" icon="plugs-connected">
            {{ __('SMTP & AI Keys') }}
        </x-ui.button>
    </x-admin.header>

    <p class="card-body mt-2 max-w-[74ch]">
        {{ __('Manage your Zimbabwe ICP target campaigns, prospect companies and decision makers, personalized email & WhatsApp templates, and 3-step automated follow-ups. Every outbound message mirrors into your Shared Inbox and pauses automatically the moment a prospect replies or unsubscribes.') }}
    </p>

    {{-- Deliverability & AI readiness strip --}}
    <div class="mt-4 flex flex-wrap items-center gap-2">
        <x-ui.badge :variant="$hasDedicatedSmtp ? 'success' : 'info'">
            {{ $hasDedicatedSmtp ? __('Dedicated Outbound SMTP active') : __('Using primary mailer (optional dedicated SMTP in Connections)') }}
        </x-ui.badge>
        <x-ui.badge :variant="$hasGeminiAi ? 'success' : 'neutral'">
            {{ $hasGeminiAi ? __('Gemini AI Personalizer connected') : __('Structured ITM draft templates active (optional Gemini AI in Connections)') }}
        </x-ui.badge>
        <a href="{{ route('solutions.index') }}" target="_blank" rel="noopener" class="ms-auto inline-flex items-center gap-1 text-meta font-semibold text-teal hover:underline">
            {{ __('View public /solutions pages') }}
            <x-ui.icon name="arrow-square-out" size="14px" />
        </a>
    </div>

    {{-- Funnel KPI cards --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('ICP Campaigns') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $totals['campaigns'] }}</p>
            <p class="mt-1 text-meta text-muted">{{ __(':active active right now', ['active' => $totals['active_campaigns']]) }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Prospects') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $totals['prospects'] }}</p>
            <p class="mt-1 text-meta text-muted">{{ __('Companies & decision makers') }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Outreach sent') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $totals['sent_total'] }}</p>
            <p class="mt-1 text-meta text-muted">{{ __(':today sent today', ['today' => $totals['sent_today']]) }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Replies') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $totals['replied'] }}</p>
            <p class="mt-1 text-meta text-muted">{{ __('Auto-paused in /admin/inbox') }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Converted leads') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $totals['converted'] }}</p>
            <p class="mt-1 text-meta text-muted">{{ __('Linked in /admin/leads') }}</p>
        </x-ui.card>
    </div>

    {{-- Campaign cards grid --}}
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($campaigns as $campaign)
            @php
                $badgeVariant = match ($campaign->status) {
                    'active' => 'success',
                    'paused' => 'attention',
                    default => 'neutral',
                };
            @endphp
            <x-ui.card class="flex flex-col justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('admin.campaigns.show', $campaign) }}" class="text-h3 font-semibold text-navy hover:text-teal">
                                {{ $campaign->name }}
                            </a>
                            @if ($campaign->estimated_market_size || $campaign->market_share_percent)
                                <p class="mt-0.5 text-xs text-muted">
                                    @if ($campaign->estimated_market_size)
                                        ~{{ $campaign->estimated_market_size }} {{ __('target orgs') }}
                                    @endif
                                    @if ($campaign->market_share_percent)
                                        · {{ $campaign->market_share_percent }}% {{ __('market share') }}
                                    @endif
                                </p>
                            @endif
                        </div>

                        <x-ui.badge :variant="$badgeVariant">
                            {{ ucfirst($campaign->status) }}
                        </x-ui.badge>
                    </div>

                    <p class="card-body mt-3 text-meta">{{ $campaign->offer_pitch }}</p>

                    <div class="mt-4 grid grid-cols-4 gap-2 rounded-control border border-line-soft bg-page/70 p-2.5 text-center dark:bg-white/4">
                        <div>
                            <span class="block text-sm font-semibold text-navy">{{ $campaign->prospects_count }}</span>
                            <span class="block text-[11px] text-muted">{{ __('Prospects') }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-semibold text-navy">{{ $campaign->sent_count }}</span>
                            <span class="block text-[11px] text-muted">{{ __('Sent') }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-semibold text-teal">{{ $campaign->replied_count }}</span>
                            <span class="block text-[11px] text-muted">{{ __('Replied') }}</span>
                        </div>
                        <div>
                            <span class="block text-sm font-semibold text-navy">{{ $campaign->converted_count }}</span>
                            <span class="block text-[11px] text-muted">{{ __('Leads') }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line-soft pt-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.button href="{{ route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'prospects']) }}" variant="secondary" class="min-h-9 px-3 py-1.5 text-xs">
                            {{ __('Prospects') }}
                        </x-ui.button>
                        <x-ui.button href="{{ route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench']) }}" variant="primary" class="min-h-9 px-3 py-1.5 text-xs">
                            {{ __('Draft & Send') }}
                        </x-ui.button>
                    </div>

                    <form method="POST" action="{{ route('admin.campaigns.status', $campaign) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $campaign->status === 'active' ? 'paused' : 'active' }}">
                        <x-ui.button type="submit" variant="quiet" class="min-h-9 px-2.5 py-1.5 text-xs">
                            {{ $campaign->status === 'active' ? __('Pause') : __('Activate') }}
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.card>
        @endforeach
    </div>

    {{-- Create new ICP campaign --}}
    <x-ui.card class="mt-8">
        <details>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                <div>
                    <h2 class="card-title">{{ __('Create a new ICP campaign') }}</h2>
                    <p class="card-body mt-0.5">{{ __('Define a new target segment in Zimbabwe with an automatic 3-step outreach sequence.') }}</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-control border border-line px-3 py-1.5 text-xs font-semibold text-navy">
                    <x-ui.icon name="plus" size="14px" />
                    {{ __('New campaign') }}
                </span>
            </summary>

            <form method="POST" action="{{ route('admin.campaigns.store') }}" class="mt-5 grid gap-4 border-t border-line-soft pt-5 sm:grid-cols-2">
                @csrf

                <x-ui.field :label="__('Campaign / Segment Name')" for="new_campaign_name" :error="$errors->first('name')">
                    <x-ui.input id="new_campaign_name" name="name" :value="old('name')" placeholder="e.g. Harare Logistics & Transport Operators" required />
                </x-ui.field>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.field :label="__('Channels')" for="new_campaign_channel">
                        <x-ui.select id="new_campaign_channel" name="channel">
                            <option value="both" selected>{{ __('Email + WhatsApp') }}</option>
                            <option value="email">{{ __('Email only') }}</option>
                            <option value="whatsapp">{{ __('WhatsApp only') }}</option>
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.field :label="__('Daily cap')" for="new_campaign_limit">
                        <x-ui.input id="new_campaign_limit" name="daily_limit" type="number" min="1" max="500" value="25" required />
                    </x-ui.field>
                    <x-ui.field :label="__('Est. market')" for="new_campaign_size">
                        <x-ui.input id="new_campaign_size" name="estimated_market_size" placeholder="e.g. 1.2K" />
                    </x-ui.field>
                </div>

                <x-ui.field :label="__('Core offer pitch')" for="new_campaign_offer" class="sm:col-span-2">
                    <x-ui.textarea id="new_campaign_offer" name="offer_pitch" rows="2" required>{{ old('offer_pitch') }}</x-ui.textarea>
                </x-ui.field>

                <x-ui.field :label="__('Prospect pain point')" for="new_campaign_pain" class="sm:col-span-2">
                    <x-ui.textarea id="new_campaign_pain" name="pain_point" rows="2" required>{{ old('pain_point') }}</x-ui.textarea>
                </x-ui.field>

                <div class="sm:col-span-2 flex justify-end">
                    <x-ui.button type="submit" icon="plus">{{ __('Create campaign') }}</x-ui.button>
                </div>
            </form>
        </details>
    </x-ui.card>
</x-layouts::admin>
