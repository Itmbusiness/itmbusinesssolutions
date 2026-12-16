<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="corporate-bank-account-checklist-zimbabwe"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:items-start"
    >
        {{-- Left: Organisation & Signatory profile --}}
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Account profile') }}</p>
            <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Tell us about your entity & signatories') }}</h2>

            <div class="mt-5 flex flex-col gap-5">
                <fieldset>
                    <legend class="field-label">{{ __('Entity type') }}</legend>
                    <div class="mt-2 flex flex-col gap-2">
                        @foreach ([
                            'plc' => __('Private Limited Company (PLC)'),
                            'pbc' => __('Private Business Corporation (PBC)'),
                            'trust' => __('Family / General Trust'),
                            'pvo' => __('PVO / Association'),
                        ] as $val => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                                <input type="radio" name="bank_entity" value="{{ $val }}" @checked($loop->first) class="size-4 accent-teal">
                                <span class="text-meta font-semibold text-navy">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <x-ui.field :label="__('Number of directors / authorised signatories')" for="signatories-count">
                    <x-ui.input id="signatories-count" name="signatories_count" type="number" min="1" max="10" value="2" />
                </x-ui.field>

                <fieldset>
                    <legend class="field-label">{{ __('Are any directors or signatories non-resident / foreign nationals?') }}</legend>
                    <div class="mt-2 grid grid-cols-2 gap-2.5">
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="foreign_directors" value="no" checked class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('No (All local)') }}</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="foreign_directors" value="yes" class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('Yes (Foreign / Diaspora)') }}</span>
                        </label>
                    </div>
                </fieldset>
            </div>
        </x-ui.card>

        {{-- Right: Checkable & printable KYC pack --}}
        <aside class="flex flex-col gap-5" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Your Zimbabwe Corporate Banking KYC Pack') }}</p>
                        <p data-output="total-items" class="mt-1 text-meta font-semibold text-navy"></p>
                    </div>
                    <button
                        type="button"
                        data-action="print"
                        class="inline-flex items-center gap-1.5 rounded-control border border-line bg-page px-3 py-1.5 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
                    >
                        <x-ui.icon name="printer" size="15px" />
                        {{ __('Print / Save Checklist') }}
                    </button>
                </div>

                <div data-output="sections" class="mt-5"></div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'corporate-bank-account-checklist-zimbabwe', 'service' => 'tin-tax-clearance'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Missing your TIN, CR6, CR16 or Company Profile? Get Bank-Ready with ITM') }}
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
                            data-analytics-label="tool-bank-account-checklist"
                            class="btn-block"
                        >
                            {{ __('Get Bank-Readiness Help on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
