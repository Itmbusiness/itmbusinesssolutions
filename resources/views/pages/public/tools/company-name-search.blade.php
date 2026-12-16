<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="company-name-search"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] lg:items-start"
    >
        {{-- Left: Proposed names + suffix + activity --}}
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('CIPZ name pre-screening') }}</p>
            <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Enter up to 5 proposed company names') }}</h2>
            <p class="card-body mt-1">{{ __('List your names in order of preference. Instant screening flags restricted terms, formatting issues and duplicates.') }}</p>

            <div class="mt-6 flex flex-col gap-6">
                <fieldset>
                    <legend class="field-label">{{ __('Entity suffix') }}</legend>
                    <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="entity_suffix" value="plc" checked class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">(Private) Limited</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="entity_suffix" value="pbc" class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">PBC</span>
                        </label>
                    </div>
                </fieldset>

                <div class="flex flex-col gap-4">
                    @for ($i = 0; $i < 5; $i++)
                        <div>
                            <x-ui.field :label="__('Proposed Name :num', ['num' => $i + 1]).($i === 0 ? ' ('.__('First Choice').')' : '')" :for="'proposed-name-'.$i">
                                <x-ui.input
                                    :id="'proposed-name-'.$i"
                                    type="text"
                                    data-name-slot="{{ $i }}"
                                    maxlength="120"
                                    :placeholder="$i === 0 ? __('e.g. Zambezi Precision Logistics') : __('Optional backup option')"
                                />
                            </x-ui.field>
                            <div data-name-feedback="{{ $i }}" aria-live="polite"></div>
                        </div>
                    @endfor
                </div>

                <x-ui.field :label="__('Core business activity (1 line)')" for="business-activity" :hint="__('CIPZ checks proposed names against your main business objective.')">
                    <x-ui.input
                        id="business-activity"
                        name="business_activity"
                        type="text"
                        maxlength="200"
                        :placeholder="__('e.g. Road freight logistics, warehousing and supply chain services')"
                    />
                </x-ui.field>
            </div>
        </x-ui.card>

        {{-- Right: Action panel --}}
        <aside class="flex flex-col gap-5 lg:sticky lg:top-24">
            <x-ui.card class="elev-md">
                <p class="card-kicker text-teal">{{ __('Next step · Official CIPZ search') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Submit your shortlist to ITM') }}</h2>
                <p data-output="count" class="mt-2 text-meta font-semibold text-teal">0 of 5 proposed names entered</p>
                <p class="card-body mt-2">
                    {{ __('Your proposed names and entity choice carry straight into our quotation form or WhatsApp so you do not need to re-type anything.') }}
                </p>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'company-name-search', 'service' => 'private-limited-company-registration'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Submit Names for Official CIPZ Name Search') }}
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
                            data-analytics-label="tool-company-name-search"
                            class="btn-block"
                        >
                            {{ __('Send Names on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker">{{ __('Common CIPZ rejection triggers') }}</p>
                <ul class="mt-3 flex flex-col gap-2 text-meta text-muted">
                    <li class="flex gap-2"><x-ui.icon name="warning-circle" size="16px" class="mt-0.5 flex-none text-gold" /><span>{{ __('Identical or phonetically too close to an existing Zimbabwe company') }}</span></li>
                    <li class="flex gap-2"><x-ui.icon name="warning-circle" size="16px" class="mt-0.5 flex-none text-gold" /><span>{{ __('Restricted terms such as Zimbabwe, National, Bank, Trust, Government or Royal without clearance') }}</span></li>
                    <li class="flex gap-2"><x-ui.icon name="warning-circle" size="16px" class="mt-0.5 flex-none text-gold" /><span>{{ __('Generic single-word names or unsupported symbols') }}</span></li>
                </ul>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
