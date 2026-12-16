<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="cost-estimator"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:items-start"
    >
        <script type="application/json" data-cost-estimator-config>@json($estimatorConfig)</script>

        {{-- Left column: Interactive selections --}}
        <div class="flex min-w-0 flex-col gap-6">
            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 1 of 3') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Choose your entity type') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Entity type') }}</legend>
                    @foreach ($estimatorConfig['entities'] as $index => $entity)
                        <label class="flex cursor-pointer items-start justify-between gap-4 rounded-control border border-line bg-page px-4 py-3 transition-colors hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <span class="flex items-start gap-3">
                                <input
                                    type="radio"
                                    name="entity"
                                    value="{{ $entity['id'] }}"
                                    @checked($index === 0)
                                    class="mt-1 size-4 accent-teal"
                                >
                                <span>
                                    <span class="block font-semibold text-navy">{{ $entity['label'] }}</span>
                                    <span class="mt-0.5 block text-[12px] text-muted">{{ $entity['turnaround'] }}</span>
                                </span>
                            </span>
                            <span class="whitespace-nowrap text-meta font-semibold text-teal">
                                {{ $entity['price_is_starting'] ? __('From ') : '' }}US${{ number_format((float) $entity['professional_fee_usd'], 0) }}
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 2 of 3') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Select optional compliance add-ons') }}</h2>
                <p class="card-body mt-1">{{ __('Add tax, tender, employer, licensing or corporate branding items you want included in the same written quote.') }}</p>
                <fieldset class="mt-4 grid gap-2.5 sm:grid-cols-2">
                    <legend class="sr-only">{{ __('Compliance add-ons') }}</legend>
                    @foreach ($estimatorConfig['addons'] as $addon)
                        <label class="flex cursor-pointer items-start justify-between gap-3 rounded-control border border-line bg-page px-3.5 py-3 transition-colors hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <span class="flex items-start gap-2.5">
                                <input
                                    type="checkbox"
                                    name="addons[]"
                                    value="{{ $addon['id'] }}"
                                    class="mt-1 size-4 accent-teal"
                                >
                                <span class="text-meta font-medium text-navy">{{ $addon['label'] }}</span>
                            </span>
                            <span class="whitespace-nowrap text-[12px] font-semibold text-teal">
                                {{ $addon['price_is_starting'] ? __('From ') : '' }}US${{ number_format((float) $addon['professional_fee_usd'], 0) }}
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 3 of 3') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Founder location') }}</h2>
                <fieldset class="mt-4 grid gap-2.5 sm:grid-cols-2">
                    <legend class="sr-only">{{ __('Founder location') }}</legend>
                    @foreach ($estimatorConfig['founder_locations'] as $index => $loc)
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 transition-colors hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input
                                type="radio"
                                name="location"
                                value="{{ $loc['id'] }}"
                                @checked($index === 0)
                                class="size-4 accent-teal"
                            >
                            <span class="text-meta font-semibold text-navy">{{ $loc['label'] }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <p data-output="location-note" class="field-hint mt-3"></p>
            </x-ui.card>
        </div>

        {{-- Right column: Live separated-fee breakdown --}}
        <aside class="flex min-w-0 flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="card-kicker text-teal">{{ __('Indicative separated-fee breakdown') }}</p>
                    <span data-output="turnaround" class="inline-flex items-center gap-1.5 rounded-full border border-teal/30 bg-teal-100/50 px-3 py-1 text-[12px] font-semibold text-navy"></span>
                </div>

                <dl class="mt-5 grid gap-4 border-y border-line py-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-meta text-muted">{{ __('Estimated ITM Professional Fees') }}</dt>
                        <dd data-output="professional-total" class="mt-1 text-h2 font-semibold text-navy">US$150</dd>
                    </div>
                    <div>
                        <dt class="text-meta text-muted">{{ __('Estimated Statutory Fees') }}</dt>
                        <dd data-output="statutory-total" class="mt-1 text-h3 font-semibold text-teal">{{ __('Confirmed in written quote') }}</dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-control bg-page px-4 py-3">
                    <p class="text-[12px] font-semibold uppercase tracking-widest text-muted">{{ __('Total Indicative Estimate') }}</p>
                    <p data-output="combined-total" class="mt-1 text-h3 font-semibold text-navy">US$150 + statutory tariffs</p>
                </div>

                <div class="mt-5 overflow-x-auto">
                    <x-ui.table class="min-w-110" :caption="__('Itemized fee separation')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Selected Item') }}</th>
                                <th scope="col">{{ __('ITM Fee') }}</th>
                                <th scope="col">{{ __('Statutory Tariff') }}</th>
                            </tr>
                        </thead>
                        <tbody data-output="breakdown"></tbody>
                    </x-ui.table>
                </div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'cost-estimator'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Lock This Estimate & Request Written Quote') }}
                    </x-ui.button>
                    @if ($whatsappDigits !== '')
                        <x-ui.button
                            data-cta="whatsapp"
                            variant="secondary"
                            icon="whatsapp-logo"
                            href="https://wa.me/{{ $whatsappDigits }}"
                            target="_blank"
                            rel="noopener"
                            data-analytics-event="whatsapp_cta_click"
                            data-analytics-label="tool-cost-estimator"
                            class="btn-block"
                        >
                            {{ __('Send Breakdown to WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
