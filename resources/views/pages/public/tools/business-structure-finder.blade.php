<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="business-structure-finder"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-start"
    >
        {{-- Left: 4-step wizard questions --}}
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 1 of 4') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('What is your primary purpose?') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Primary purpose') }}</legend>
                    @foreach ([
                        ['profit', __('For-profit commercial business'), __('Trading, contracting, retail, services, logistics or consulting')],
                        ['family_assets', __('Family asset protection or estate holding'), __('Protecting property, investments or multi-generational assets')],
                        ['non_profit', __('Non-profit, charity, NGO or membership association'), __('Community impact, donor grants or club governance')],
                    ] as [$val, $label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="purpose" value="{{ $val }}" @checked($loop->first) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 2 of 4') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Ownership & growth plans') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Ownership and growth plans') }}</legend>
                    @foreach ([
                        ['solo_small', __('Solo founder or small family team'), __('Keeping ownership simple with 1–3 close founders')],
                        ['investors_growth', __('Planning to bring in investors or multiple shareholders'), __('Issuing equity shares, partner buy-ins or institutional expansion')],
                    ] as [$val, $label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="ownership" value="{{ $val }}" @checked($loop->first) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 3 of 4') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Tender & corporate banking plans') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Tender and banking plans') }}</legend>
                    @foreach ([
                        ['tenders_credit', __('Bidding for PRAZ government/corporate tenders or bank credit'), __('Need maximum institutional credibility with buyers and lenders')],
                        ['local_trading', __('Direct trading with SMEs and walk-in clients'), __('Focused on direct commercial sales without large public tenders yet')],
                    ] as [$val, $label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="tenders" value="{{ $val }}" @checked($loop->first) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 4 of 4') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Ongoing governance & compliance budget') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Governance preference') }}</legend>
                    @foreach ([
                        ['low_overhead', __('Prefer lower annual secretarial upkeep'), __('Keep statutory administration as light and cost-effective as possible')],
                        ['full_governance', __('Ready for full corporate governance'), __('Comfortable maintaining share registers, resolutions and CR5/CR6/CR16 records')],
                    ] as [$val, $label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="overhead" value="{{ $val }}" @checked($loop->first) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>
        </div>

        {{-- Right: Recommendation + 5-row comparison table --}}
        <aside class="flex min-w-0 flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md min-w-0">
                <p class="card-kicker text-teal">{{ __('Recommended structure') }}</p>
                <h2 data-output="recommended-title" class="text-h2 mt-1 font-semibold tracking-tight text-navy">
                    {{ __('Private Limited Company (PLC)') }}
                </h2>
                <p data-output="recommended-fee" class="mt-1 text-meta font-semibold text-teal"></p>

                <div class="mt-5 border-t border-line-soft pt-5">
                    <h3 class="text-meta font-semibold uppercase tracking-[0.12em] text-navy">{{ __('Why this fits you') }}</h3>
                    <ul data-output="reasons" class="mt-3 flex flex-col gap-2.5"></ul>
                </div>

                <div class="mt-6 overflow-x-auto">
                    <x-ui.table :caption="__('Side-by-side comparison against runner-up structure')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Factor') }}</th>
                                <th scope="col" data-output="col-primary">{{ __('Recommended') }}</th>
                                <th scope="col" data-output="col-secondary">{{ __('Runner-up') }}</th>
                            </tr>
                        </thead>
                        <tbody data-output="comparison-body"></tbody>
                    </x-ui.table>
                </div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'business-structure-finder'])" icon-trailing="arrow-right" class="btn-block">
                        <span data-cta="quote-label">{{ __('Start Your Registration') }}</span>
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('tools.show', 'company-registration-cost-calculator')" class="btn-block">
                        {{ __('Estimate Total Costs in Cost Calculator') }}
                    </x-ui.button>
                    @if ($whatsappDigits !== '')
                        <x-ui.button
                            data-cta="whatsapp"
                            variant="ghost"
                            icon="whatsapp-logo"
                            href="https://wa.me/{{ $whatsappDigits }}"
                            target="_blank"
                            rel="noopener"
                            data-analytics-event="whatsapp_cta_click"
                            data-analytics-label="tool-business-structure-finder"
                            class="btn-block"
                        >
                            {{ __('Confirm Structure on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
