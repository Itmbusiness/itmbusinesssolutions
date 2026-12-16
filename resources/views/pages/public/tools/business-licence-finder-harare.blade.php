<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="business-licence-finder-harare"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-start"
    >
        {{-- Left: Business category & premises status --}}
        <div class="flex flex-col gap-5">
            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 1 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Select your business category') }}</h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Business category') }}</legend>
                    @foreach ([
                        ['retail_office', __('Retail Shop / Commercial Office'), __('Shops, salons, clinics, consulting offices and showrooms')],
                        ['food_handling', __('Restaurant / Takeaway / Food Handling'), __('Restaurants, cafes, bakeries, butcheries and catering kitchens')],
                        ['warehouse_industrial', __('Warehouse / Light Industrial Premises'), __('Storage depots, workshops and manufacturing units')],
                        ['passenger_transport', __('Passenger Transport (Omnibus / Shuttle)'), __('Commuter omnibuses, staff shuttles and tourist coaches')],
                        ['freight_logistics', __('Freight / Haulage / Logistics Operator'), __('Commercial trucks, haulage fleets and distribution vehicles')],
                    ] as [$val, $label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="licence_category" value="{{ $val }}" @checked($loop->first) class="mt-1 size-4 accent-teal">
                            <span>
                                <span class="block font-semibold text-navy">{{ $label }}</span>
                                <span class="mt-0.5 block text-[12px] text-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Step 2 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Premises / operating base status') }}</h2>
                <fieldset class="mt-4 grid gap-2.5 sm:grid-cols-2">
                    <legend class="sr-only">{{ __('Premises status') }}</legend>
                    <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                        <input type="radio" name="premises_status" value="leased" checked class="size-4 accent-teal">
                        <span class="text-meta font-semibold text-navy">{{ __('Leased Premises') }}</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                        <input type="radio" name="premises_status" value="owned" class="size-4 accent-teal">
                        <span class="text-meta font-semibold text-navy">{{ __('Owned Premises') }}</span>
                    </label>
                </fieldset>
            </x-ui.card>
        </div>

        {{-- Right: Tailored printable statutory checklist --}}
        <aside class="flex flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Required statutory checklist') }}</p>
                        <p data-output="authority" class="mt-1 text-meta font-medium text-muted"></p>
                    </div>
                    <button
                        type="button"
                        data-action="print"
                        class="inline-flex items-center gap-1.5 rounded-control border border-line bg-page px-3 py-1.5 text-[13px] font-semibold text-navy hover:border-teal hover:text-teal"
                    >
                        <x-ui.icon name="printer" size="15px" />
                        {{ __('Print Checklist') }}
                    </button>
                </div>

                <ul data-output="checklist" class="mt-5 flex flex-col gap-2.5"></ul>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'business-licence-finder-harare', 'service' => 'harare-business-licence'])" icon-trailing="arrow-right" class="btn-block">
                        <span data-cta="quote-label">{{ __('Let ITM Handle Your Harare Shop Licence Application') }}</span>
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
                            data-analytics-label="tool-business-licence-finder-harare"
                            class="btn-block"
                        >
                            {{ __('Discuss Licensing Requirements on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
