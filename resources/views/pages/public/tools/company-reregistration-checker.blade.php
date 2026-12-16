<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="company-reregistration-checker"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-start"
    >
        {{-- Left: 2 quick diagnostic questions --}}
        <div class="flex flex-col gap-5">
            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 1 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">
                    {{ __('Was your company or PBC incorporated before February 2020?') }}
                </h2>
                <p class="card-body mt-1">{{ __('Check the registration date printed on your Certificate of Incorporation (under the old Companies Act).') }}</p>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Incorporated before February 2020') }}</legend>
                    @foreach ([
                        ['yes', __('Yes — incorporated before February 2020')],
                        ['no', __('No — incorporated in February 2020 or later')],
                        ['unsure', __('Not sure / I need ITM to check our records')],
                    ] as [$val, $label])
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="before_2020" value="{{ $val }}" @checked($loop->first) class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('Question 2 of 2') }}</p>
                <h2 class="text-h3 mt-1 font-semibold tracking-tight">
                    {{ __('Have you already completed electronic CIPZ re-registration and received a new digital certificate?') }}
                </h2>
                <fieldset class="mt-4 flex flex-col gap-2.5">
                    <legend class="sr-only">{{ __('Completed electronic re-registration') }}</legend>
                    @foreach ([
                        ['no', __('No — we still hold our original paper certificate only')],
                        ['yes', __('Yes — we have our new electronic CIPZ certificate')],
                        ['unsure', __('Not sure whether an agent completed this')],
                    ] as [$val, $label])
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 hover:border-teal has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="completed_electronic" value="{{ $val }}" @checked($loop->first) class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
            </x-ui.card>
        </div>

        {{-- Right: Live compliance status + document checklist --}}
        <aside class="flex flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span data-output="badge" class="inline-flex items-center rounded-full border border-problem/40 bg-problem-tint px-3 py-1 text-[12px] font-semibold text-problem">
                        {{ __('Action Required: Re-Registration Mandatory') }}
                    </span>
                    <span class="text-[12px] font-semibold text-muted">{{ __('S.I. 76 of 2026 · Deadline: 20 April 2028') }}</span>
                </div>

                <h2 data-output="headline" class="text-h3 mt-4 font-semibold tracking-tight text-navy"></h2>
                <p data-output="explanation" class="card-body mt-2"></p>

                <div class="mt-6 border-t border-line-soft pt-5">
                    <h3 class="text-meta font-semibold uppercase tracking-[0.12em] text-navy">{{ __('Documents & next checks') }}</h3>
                    <ul data-output="documents" class="mt-3 flex flex-col gap-2"></ul>
                </div>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'company-reregistration-checker', 'service' => 'company-re-registration'])" icon-trailing="arrow-right" class="btn-block">
                        <span data-cta="quote-label">{{ __('Request Company Re-Registration Quote') }}</span>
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
                            data-analytics-label="tool-company-reregistration-checker"
                            class="btn-block"
                        >
                            {{ __('Confirm Standing on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
