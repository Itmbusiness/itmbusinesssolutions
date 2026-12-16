@php
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
    $targetYear = (int) date('Y') + 1;
@endphp

<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="zimbabwe-compliance-calendar"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        data-calendar-year="{{ $targetYear }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:items-start"
    >
        {{-- Left: Profile & Active Registrations --}}
        <div class="flex flex-col gap-5">
            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 1 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Entity & incorporation month') }}</h2>

                <div class="mt-4 flex flex-col gap-4">
                    <fieldset>
                        <legend class="field-label">{{ __('Entity type') }}</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach (['plc' => 'PLC', 'pbc' => 'PBC', 'trust' => 'Trust', 'pvo' => 'PVO'] as $val => $label)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-control border border-line bg-page px-3.5 py-2.5 has-checked:border-teal has-checked:bg-teal-100/35">
                                    <input type="radio" name="calendar_entity" value="{{ $val }}" @checked($loop->first) class="size-4 accent-teal">
                                    <span class="text-meta font-semibold text-navy">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <x-ui.field :label="__('Month of incorporation')" for="incorporation-month" :hint="__('Used to calculate your CIPZ Annual Return 21-day anniversary deadline.')">
                        <x-ui.select id="incorporation-month" name="incorporation_month">
                            @foreach ($months as $num => $monthName)
                                <option value="{{ $num }}">{{ $monthName }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                </div>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 2 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Active registrations') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Active statutory registrations') }}</legend>
                    @foreach ([
                        ['qpds', __('ZIMRA Income Tax & QPDs'), __('25 Mar (10%), 25 Jun (25%), 25 Sep (30%), 20 Dec (35%) + Annual ITF12C'), true],
                        ['paye', __('ZIMRA PAYE Employer'), __('Monthly by the 10th of the following month'), true],
                        ['nssa', __('NSSA Employer (P4 Returns)'), __('Monthly by the 10th of the following month'), true],
                        ['vat', __('ZIMRA VAT Registered'), __('Monthly by the 25th of the following month'), false],
                        ['praz', __('PRAZ eGP Supplier'), __('Annual supplier category renewal cycle'), false],
                        ['harare_licence', __('City of Harare Shop / Business Licence'), __('Annual municipal licence & safety clearance renewal'), false],
                    ] as [$val, $label, $hint, $defaultChecked])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="checkbox" name="registrations[]" value="{{ $val }}" @checked($defaultChecked) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block text-meta font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>
        </div>

        {{-- Right: Visual 12-Month Timeline + .ics Download --}}
        <aside class="flex flex-col gap-5" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Your personalised compliance schedule') }}</p>
                        <p data-output="count" class="mt-1 text-meta font-semibold text-navy"></p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            data-action="download-ics"
                            class="inline-flex items-center gap-1.5 rounded-control bg-teal px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-teal-600"
                        >
                            <x-ui.icon name="download-simple" size="15px" />
                            {{ __('Download .ics Calendar') }}
                        </button>
                        <button
                            type="button"
                            data-action="print"
                            class="inline-flex items-center gap-1.5 rounded-control border border-line bg-page px-3 py-2 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
                        >
                            <x-ui.icon name="printer" size="15px" />
                            {{ __('Print') }}
                        </button>
                    </div>
                </div>

                <div data-output="timeline" class="mt-5 flex flex-col gap-3"></div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'zimbabwe-compliance-calendar', 'service' => 'tax-returns-submission'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Let ITM Manage Your Annual Returns & Monthly Tax Filings') }}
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
                            data-analytics-label="tool-compliance-calendar"
                            class="btn-block"
                        >
                            {{ __('Discuss Ongoing Compliance Support on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
