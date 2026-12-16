<x-public.tool-layout
    :tool="$tool"
    :related-services="$relatedServices"
    :sibling-tools="$siblingTools"
    :schema="$schema"
>
    <div
        data-tool="zimra-paye-nssa-calculator"
        data-quote-url="{{ $quoteUrl }}"
        data-whatsapp-digits="{{ $whatsappDigits }}"
        class="grid gap-8 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-start"
    >
        <script type="application/json" data-tax-rates>@json($taxRates)</script>

        {{-- Left: Payroll inputs --}}
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Monthly salary details') }}</p>
            <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Enter monthly earnings & deductions') }}</h2>

            <div class="mt-5 flex flex-col gap-5">
                <fieldset>
                    <legend class="field-label">{{ __('Payroll currency') }}</legend>
                    <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="payroll_currency" value="USD" checked class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('USD (US Dollars)') }}</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-control border border-line bg-page px-4 py-3 has-checked:border-teal has-checked:bg-teal-100/35">
                            <input type="radio" name="payroll_currency" value="ZiG" class="size-4 accent-teal">
                            <span class="text-meta font-semibold text-navy">{{ __('ZiG (Zimbabwe Gold)') }}</span>
                        </label>
                    </div>
                </fieldset>

                <x-ui.field :label="__('Gross monthly basic salary')" for="gross-salary" :hint="__('NSSA 4.5% applies to basic earnings up to the monthly insurable ceiling.')">
                    <x-ui.input id="gross-salary" name="gross_salary" type="number" min="0" step="0.01" value="800" />
                </x-ui.field>

                <x-ui.field :label="__('Optional taxable monthly allowances')" for="taxable-allowances" :hint="__('Housing, transport or cash allowances taxed with salary.')">
                    <x-ui.input id="taxable-allowances" name="taxable_allowances" type="number" min="0" step="0.01" value="0" />
                </x-ui.field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field :label="__('Approved pension contribution (optional)')" for="pension-deduction" :hint="__('Employee portion deducted before PAYE.')">
                        <x-ui.input id="pension-deduction" name="pension_deduction" type="number" min="0" step="0.01" value="0" />
                    </x-ui.field>
                    <x-ui.field :label="__('Medical aid contribution (optional)')" for="medical-aid" :hint="__('50% tax credit applied against calculated PAYE.')">
                        <x-ui.input id="medical-aid" name="medical_aid" type="number" min="0" step="0.01" value="0" />
                    </x-ui.field>
                </div>
            </div>
        </x-ui.card>

        {{-- Right: Payslip & Employer Cost summary --}}
        <aside class="flex min-w-0 flex-col gap-5 lg:sticky lg:top-24" aria-live="polite">
            <x-ui.card class="elev-md min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="card-kicker text-teal">{{ __('Estimated monthly payslip summary') }}</p>
                    <span data-output="marginal-rate" class="rounded-full border border-teal/30 bg-teal-100/50 px-3 py-0.5 text-[12px] font-semibold text-navy">25% band</span>
                </div>

                <dl class="mt-5 grid gap-4 border-y border-line py-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-meta text-muted">{{ __('Net Take-Home Pay') }}</dt>
                        <dd data-output="net-pay" class="mt-1 text-h2 font-semibold text-navy">US$0.00</dd>
                    </div>
                    <div>
                        <dt class="text-meta text-muted">{{ __('Total Employer Cost (incl. NSSA)') }}</dt>
                        <dd data-output="employer-cost" class="mt-1 text-h3 font-semibold text-teal">US$0.00</dd>
                    </div>
                </dl>

                <div class="mt-4 overflow-x-auto">
                    <x-ui.table :caption="__('Monthly PAYE, AIDS Levy and NSSA breakdown')">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Line Item') }}</th>
                                <th scope="col">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('Total Gross Monthly Earnings') }}</th>
                                <td data-output="total-gross" class="font-semibold text-navy">US$0.00</td>
                            </tr>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('Taxable Income (after NSSA & Pension)') }}</th>
                                <td data-output="taxable-income" class="text-ink">US$0.00</td>
                            </tr>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('ZIMRA PAYE (after credits)') }}</th>
                                <td data-output="paye" class="font-semibold text-navy">US$0.00</td>
                            </tr>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('AIDS Levy (3% of PAYE)') }}</th>
                                <td data-output="aids-levy" class="text-ink">US$0.00</td>
                            </tr>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('NSSA Employee (4.5%, capped)') }}</th>
                                <td data-output="nssa-employee" class="text-ink">US$0.00</td>
                            </tr>
                            <tr>
                                <th scope="row" class="font-normal">{{ __('NSSA Employer Contribution (4.5%, capped)') }}</th>
                                <td data-output="nssa-employer" class="font-semibold text-teal">US$0.00</td>
                            </tr>
                        </tbody>
                    </x-ui.table>
                </div>

                <p data-output="nssa-ceiling-note" class="field-hint mt-3"></p>

                <div class="mt-6 flex flex-col gap-3">
                    <x-ui.button data-cta="quote" :href="route('quote.create', ['tool' => 'zimra-paye-nssa-calculator', 'service' => 'nssa-p4-returns'])" icon-trailing="arrow-right" class="btn-block">
                        {{ __('Need help with monthly PAYE or NSSA P4 Returns? Request Support') }}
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
                            data-analytics-label="tool-paye-nssa-calculator"
                            class="btn-block"
                        >
                            {{ __('Ask About Employer Compliance on WhatsApp') }}
                        </x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        </aside>
    </div>
</x-public.tool-layout>
