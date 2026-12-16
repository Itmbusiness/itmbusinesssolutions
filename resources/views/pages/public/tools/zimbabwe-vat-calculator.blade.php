<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="zimbabwe-vat-calculator"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-start"
    >
        <script type="application/json" data-tax-rates>@json($taxRates)</script>

        {{-- Left: VAT calculation inputs --}}
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('VAT calculation & threshold check') }}</p>
            <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Enter invoice amount & calculation mode') }}</h2>

            <div class="mt-5 flex flex-col gap-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <fieldset>
                        <legend class="field-label">{{ __('Currency') }}</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-control border border-line bg-page px-3 py-2.5 has-checked:border-teal has-checked:bg-teal-100/35">
                                <input type="radio" name="vat_currency" value="USD" checked class="size-4 accent-teal">
                                <span class="text-meta font-semibold text-navy">USD</span>
                            </label>
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-control border border-line bg-page px-3 py-2.5 has-checked:border-teal has-checked:bg-teal-100/35">
                                <input type="radio" name="vat_currency" value="ZiG" class="size-4 accent-teal">
                                <span class="text-meta font-semibold text-navy">ZiG</span>
                            </label>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="field-label">{{ __('VAT rate') }}</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-control border border-line bg-page px-3 py-2.5 has-checked:border-teal has-checked:bg-teal-100/35">
                                <input type="radio" name="vat_rate" value="standard" checked class="size-4 accent-teal">
                                <span class="text-meta font-semibold text-navy">15.5% (2026)</span>
                            </label>
                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-control border border-line bg-page px-3 py-2.5 has-checked:border-teal has-checked:bg-teal-100/35">
                                <input type="radio" name="vat_rate" value="legacy" class="size-4 accent-teal">
                                <span class="text-meta font-semibold text-navy">15% (Legacy)</span>
                            </label>
                        </div>
                    </fieldset>
                </div>

                <fieldset>
                    <legend class="field-label">{{ __('Calculation mode') }}</legend>
                    <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="vat_mode" value="add" checked class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('Add VAT (Exclusive → Inclusive)') }}</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="vat_mode" value="extract" class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('Extract VAT (Inclusive → Exclusive)') }}</span>
                        </label>
                    </div>
                </fieldset>

                <x-ui.field :label="__('Invoice amount')" for="vat-amount">
                    <x-ui.input id="vat-amount" name="vat_amount" type="number" min="0" step="0.01" value="1000" />
                </x-ui.field>

                <x-ui.field
                    :label="__('Optional: Estimated 12-month taxable turnover')"
                    for="annual-turnover"
                    :hint="__('Check whether your rolling 12-month turnover meets Zimbabwe’s US$25,000 compulsory VAT & Virtual Fiscalisation threshold.')"
                >
                    <x-ui.input id="annual-turnover" name="annual_turnover" type="number" min="0" step="100" placeholder="e.g. 28000" />
                </x-ui.field>
            </div>
        </x-ui.card>

        {{-- Right: Instant Net / VAT / Gross output + Threshold alert --}}
        <aside class="flex flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Instant VAT breakdown') }}</p>
                        <p data-output="rate-label" class="mt-0.5 text-[12px] font-semibold text-muted">15.5% VAT</p>
                    </div>
                    <button
                        type="button"
                        data-action="copy-vat"
                        class="inline-flex items-center gap-1.5 rounded-control border border-line bg-page px-3 py-1.5 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
                    >
                        <x-ui.icon name="copy" size="15px" />
                        {{ __('Copy Figures') }}
                    </button>
                </div>

                <dl class="mt-5 grid gap-4 border-y border-line py-5 sm:grid-cols-3">
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-[0.08em] text-muted">{{ __('Net (Excl. VAT)') }}</dt>
                        <dd data-output="net" class="mt-1 text-h3 font-semibold text-navy">US$1,000.00</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-[0.08em] text-muted">{{ __('VAT Amount') }}</dt>
                        <dd data-output="vat" class="mt-1 text-h3 font-semibold text-teal">US$155.00</dd>
                    </div>
                    <div>
                        <dt class="text-[12px] font-semibold uppercase tracking-[0.08em] text-muted">{{ __('Gross (Incl. VAT)') }}</dt>
                        <dd data-output="gross" class="mt-1 text-h3 font-semibold text-navy">US$1,155.00</dd>
                    </div>
                </dl>

                <div data-output="threshold-box" class="mt-5 rounded-control border border-line bg-page p-4 text-meta text-ink">
                    <p data-output="threshold-text"></p>
                </div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'zimbabwe-vat-calculator', 'service' => 'vat-registration'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Get VAT Registration & Virtual Fiscalisation Quote') }}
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
                            data-analytics-label="tool-vat-calculator"
                            class="btn-block"
                        >
                            {{ __('Ask About VAT & FDMS on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
