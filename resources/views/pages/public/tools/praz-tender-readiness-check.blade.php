@php
    $checklistItems = [
        ['id' => 'incorporation', 'title' => __('Valid Certificate of Incorporation (PLC or PBC)'), 'hint' => __('Electronic CIPZ certificate or valid legacy certificate')],
        ['id' => 'cr6-cr5', 'title' => __('Updated CR6 (List of Directors) & CR5 (Registered Office)'), 'hint' => __('Current directors and physical office record matching CIPZ')],
        ['id' => 'itf263', 'title' => __('Current ZIMRA ITF263 Tax Clearance Certificate'), 'hint' => __('Valid current-period clearance linked to your ZIMRA TIN')],
        ['id' => 'nssa', 'title' => __('Valid NSSA Compliance Certificate'), 'hint' => __('Required for employers and most public tender submissions')],
        ['id' => 'praz', 'title' => __('Active PRAZ eGP Portal Account & Category Registration'), 'hint' => __('Registered in the procurement categories you intend to bid on')],
        ['id' => 'profile-bank', 'title' => __('Professional Company Profile & Corporate Bank Account'), 'hint' => __('Capability profile plus active local corporate bank letter')],
    ];
@endphp

<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="tender-readiness"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        data-tender-package="{{ $tenderPackage?->slug ?? '' }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-start"
    >
        <script type="application/json" data-tender-services>@json($serviceUrls)</script>

        {{-- Left: 6-Item Diagnostic --}}
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('6-item diagnostic checklist') }}</p>
            <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Tick the documents your company already holds') }}</h2>
            <p class="card-body mt-1">{{ __('Your tender readiness score and missing compliance action list update instantly.') }}</p>

            <fieldset class="mt-5 flex flex-col gap-3">
                <legend class="sr-only">{{ __('Tender readiness documents') }}</legend>
                @foreach ($checklistItems as $item)
                    <label class="flex cursor-pointer items-start gap-3.5 rounded-control border border-line bg-page px-4 py-3.5 transition-colors hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                        <input
                            type="checkbox"
                            name="tender_items[]"
                            value="{{ $item['id'] }}"
                            class="mt-1 size-4 flex-none accent-teal"
                        >
                        <span>
                            <span class="block font-semibold text-navy">{{ $item['title'] }}</span>
                            <span class="mt-0.5 block text-[13px] text-muted">{{ $item['hint'] }}</span>
                        </span>
                    </label>
                @endforeach
            </fieldset>
        </x-ui.card>

        {{-- Right: Live Score & Missing Requirements --}}
        <aside class="flex flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex items-baseline justify-between gap-4">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Your Tender Readiness Score') }}</p>
                        <p data-output="status" class="mt-1 text-meta font-medium text-muted"></p>
                    </div>
                    <p class="text-h1 font-semibold tracking-tight text-navy">
                        <span data-output="score">0/6</span>
                    </p>
                </div>

                <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-page">
                    <div
                        data-output="bar"
                        role="progressbar"
                        aria-valuemin="0"
                        aria-valuemax="6"
                        aria-valuenow="0"
                        aria-label="{{ __('Tender readiness score') }}"
                        class="h-full rounded-full bg-teal transition-all duration-300"
                        style="width: 0%"
                    ></div>
                </div>

                <div class="mt-6">
                    <h3 class="text-meta font-semibold uppercase tracking-[0.12em] text-navy">{{ __('Missing requirements to close') }}</h3>
                    <ul data-output="missing-list" class="mt-3 flex flex-col gap-2.5"></ul>
                </div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'tender-readiness', 'goal' => 'tenders'])" icon-trailing="arrow-right" class="btn-block">
                        <span data-cta="quote-label">{{ __('Get a Custom Quote for Your Missing 6 Items') }}</span>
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
                            data-analytics-label="tool-tender-readiness"
                            class="btn-block"
                        >
                            {{ __('Discuss Missing Items on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
