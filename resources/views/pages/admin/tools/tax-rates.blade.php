@php
    $usdBrackets = old('usd_brackets', collect(data_get($taxRates, 'paye_monthly_brackets.USD', []))->map(fn (array $row) => [
        'min' => $row['min'],
        'max' => $row['max'],
        'rate_percent' => round(((float) $row['rate']) * 100, 2),
        'deduct' => $row['deduct'],
    ])->all());

    $zigBrackets = old('zig_brackets', collect(data_get($taxRates, 'paye_monthly_brackets.ZiG', []))->map(fn (array $row) => [
        'min' => $row['min'],
        'max' => $row['max'],
        'rate_percent' => round(((float) $row['rate']) * 100, 2),
        'deduct' => $row['deduct'],
    ])->all());
@endphp

<x-layouts::admin :title="__('ZIMRA, NSSA & VAT Rates')">
    <x-admin.header :title="__('ZIMRA, NSSA & VAT Rates')" :back="route('admin.tools.index')" :back-label="__('Tools')">
        <x-ui.badge :variant="$hasCustomTaxRates ? 'info' : 'neutral'">
            {{ $hasCustomTaxRates ? __('Custom override active') : __('Bundled defaults') }}
        </x-ui.badge>
    </x-admin.header>

    <p class="card-body mt-2 max-w-[70ch]">
        {{ __('Rates saved here immediately power the live Zimbabwe VAT Calculator and ZIMRA PAYE & NSSA Calculator. Enter percentages as normal numbers (for example 15.5 for 15.5%, or 4.5 for 4.5%).') }}
    </p>

    <form method="POST" action="{{ route('admin.tools.tax-rates.update') }}" class="mt-6">
        @csrf
        @method('PUT')

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex flex-col gap-4">
                {{-- Table metadata --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('Tax table version & source note') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <x-ui.field :label="__('Version label')" for="version" :error="$errors->first('version')">
                            <x-ui.input id="version" name="version" :value="old('version', $taxRates['version'] ?? '2026-01')" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Source note')" for="source_note" :error="$errors->first('source_note')" class="sm:col-span-2">
                            <x-ui.textarea id="source_note" name="source_note" rows="2" required>{{ old('source_note', $taxRates['source_note'] ?? '') }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- VAT settings --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('VAT rates & registration thresholds') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <x-ui.field :label="__('Standard VAT rate (%)')" for="vat_standard_percent" :error="$errors->first('vat_standard_percent')">
                            <x-ui.input id="vat_standard_percent" name="vat_standard_percent" type="number" step="0.01" min="0" max="100" :value="old('vat_standard_percent', round(((float) data_get($taxRates, 'vat.standard_rate', 0.155)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Legacy / comparison VAT (%)')" for="vat_legacy_percent" :error="$errors->first('vat_legacy_percent')">
                            <x-ui.input id="vat_legacy_percent" name="vat_legacy_percent" type="number" step="0.01" min="0" max="100" :value="old('vat_legacy_percent', round(((float) data_get($taxRates, 'vat.legacy_rate', 0.15)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Mandatory threshold (USD)')" for="vat_mandatory_threshold_usd" :error="$errors->first('vat_mandatory_threshold_usd')">
                            <x-ui.input id="vat_mandatory_threshold_usd" name="vat_mandatory_threshold_usd" type="number" step="1" min="0" :value="old('vat_mandatory_threshold_usd', data_get($taxRates, 'vat.mandatory_threshold_usd', 25000))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Approaching threshold (USD)')" for="vat_approaching_threshold_usd" :error="$errors->first('vat_approaching_threshold_usd')">
                            <x-ui.input id="vat_approaching_threshold_usd" name="vat_approaching_threshold_usd" type="number" step="1" min="0" :value="old('vat_approaching_threshold_usd', data_get($taxRates, 'vat.approaching_threshold_usd', 20000))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Mandatory threshold (ZiG)')" for="vat_mandatory_threshold_zig" :error="$errors->first('vat_mandatory_threshold_zig')">
                            <x-ui.input id="vat_mandatory_threshold_zig" name="vat_mandatory_threshold_zig" type="number" step="1" min="0" :value="old('vat_mandatory_threshold_zig', data_get($taxRates, 'vat.mandatory_threshold_zig', 700000))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Approaching threshold (ZiG)')" for="vat_approaching_threshold_zig" :error="$errors->first('vat_approaching_threshold_zig')">
                            <x-ui.input id="vat_approaching_threshold_zig" name="vat_approaching_threshold_zig" type="number" step="1" min="0" :value="old('vat_approaching_threshold_zig', data_get($taxRates, 'vat.approaching_threshold_zig', 560000))" required />
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- AIDS Levy, Medical Aid & NSSA --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('AIDS Levy, Medical Aid & NSSA POBS') }}</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <x-ui.field :label="__('AIDS Levy (%)')" for="aids_levy_percent" :error="$errors->first('aids_levy_percent')">
                            <x-ui.input id="aids_levy_percent" name="aids_levy_percent" type="number" step="0.01" min="0" max="100" :value="old('aids_levy_percent', round(((float) ($taxRates['aids_levy_rate'] ?? 0.03)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('Medical Aid credit (%)')" for="medical_aid_credit_percent" :error="$errors->first('medical_aid_credit_percent')">
                            <x-ui.input id="medical_aid_credit_percent" name="medical_aid_credit_percent" type="number" step="0.01" min="0" max="100" :value="old('medical_aid_credit_percent', round(((float) ($taxRates['medical_aid_credit_rate'] ?? 0.5)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('NSSA employee rate (%)')" for="nssa_employee_percent" :error="$errors->first('nssa_employee_percent')">
                            <x-ui.input id="nssa_employee_percent" name="nssa_employee_percent" type="number" step="0.01" min="0" max="100" :value="old('nssa_employee_percent', round(((float) data_get($taxRates, 'nssa.employee_rate', 0.045)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('NSSA employer rate (%)')" for="nssa_employer_percent" :error="$errors->first('nssa_employer_percent')">
                            <x-ui.input id="nssa_employer_percent" name="nssa_employer_percent" type="number" step="0.01" min="0" max="100" :value="old('nssa_employer_percent', round(((float) data_get($taxRates, 'nssa.employer_rate', 0.045)) * 100, 2))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('NSSA monthly cap (USD)')" for="nssa_ceiling_usd" :error="$errors->first('nssa_ceiling_usd')">
                            <x-ui.input id="nssa_ceiling_usd" name="nssa_ceiling_usd" type="number" step="0.01" min="0" :value="old('nssa_ceiling_usd', data_get($taxRates, 'nssa.ceiling_usd', 700))" required />
                        </x-ui.field>
                        <x-ui.field :label="__('NSSA monthly cap (ZiG)')" for="nssa_ceiling_zig" :error="$errors->first('nssa_ceiling_zig')">
                            <x-ui.input id="nssa_ceiling_zig" name="nssa_ceiling_zig" type="number" step="0.01" min="0" :value="old('nssa_ceiling_zig', data_get($taxRates, 'nssa.ceiling_zig', 19600))" required />
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- USD Monthly PAYE Brackets --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('Monthly PAYE tax brackets (USD)') }}</h2>
                    <p class="card-body mt-1">{{ __('Leave "Max" blank on the top bracket for unlimited income above the minimum.') }}</p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-120 border-collapse text-left text-meta">
                            <thead>
                                <tr class="border-b border-line text-[12px] font-semibold uppercase tracking-wider text-muted">
                                    <th class="pb-2 pe-2">{{ __('Min (USD)') }}</th>
                                    <th class="pb-2 pe-2">{{ __('Max (USD)') }}</th>
                                    <th class="pb-2 pe-2">{{ __('Rate (%)') }}</th>
                                    <th class="pb-2">{{ __('Deduct (USD)') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($usdBrackets as $i => $row)
                                    <tr>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="usd_brackets[{{ $i }}][min]" type="number" step="0.01" min="0" :value="$row['min']" required aria-label="{{ __('USD bracket :num minimum', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="usd_brackets[{{ $i }}][max]" type="number" step="0.01" min="0" placeholder="{{ __('No limit') }}" :value="$row['max']" aria-label="{{ __('USD bracket :num maximum', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="usd_brackets[{{ $i }}][rate_percent]" type="number" step="0.01" min="0" max="100" :value="$row['rate_percent']" required aria-label="{{ __('USD bracket :num rate percent', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2">
                                            <x-ui.input name="usd_brackets[{{ $i }}][deduct]" type="number" step="0.01" min="0" :value="$row['deduct']" required aria-label="{{ __('USD bracket :num deduction', ['num' => $i + 1]) }}" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>

                {{-- ZiG Monthly PAYE Brackets --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('Monthly PAYE tax brackets (ZiG)') }}</h2>
                    <p class="card-body mt-1">{{ __('Leave "Max" blank on the top bracket for unlimited income above the minimum.') }}</p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-120 border-collapse text-left text-meta">
                            <thead>
                                <tr class="border-b border-line text-[12px] font-semibold uppercase tracking-wider text-muted">
                                    <th class="pb-2 pe-2">{{ __('Min (ZiG)') }}</th>
                                    <th class="pb-2 pe-2">{{ __('Max (ZiG)') }}</th>
                                    <th class="pb-2 pe-2">{{ __('Rate (%)') }}</th>
                                    <th class="pb-2">{{ __('Deduct (ZiG)') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-soft">
                                @foreach ($zigBrackets as $i => $row)
                                    <tr>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="zig_brackets[{{ $i }}][min]" type="number" step="0.01" min="0" :value="$row['min']" required aria-label="{{ __('ZiG bracket :num minimum', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="zig_brackets[{{ $i }}][max]" type="number" step="0.01" min="0" placeholder="{{ __('No limit') }}" :value="$row['max']" aria-label="{{ __('ZiG bracket :num maximum', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2 pe-2">
                                            <x-ui.input name="zig_brackets[{{ $i }}][rate_percent]" type="number" step="0.01" min="0" max="100" :value="$row['rate_percent']" required aria-label="{{ __('ZiG bracket :num rate percent', ['num' => $i + 1]) }}" />
                                        </td>
                                        <td class="py-2">
                                            <x-ui.input name="zig_brackets[{{ $i }}][deduct]" type="number" step="0.01" min="0" :value="$row['deduct']" required aria-label="{{ __('ZiG bracket :num deduction', ['num' => $i + 1]) }}" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            </div>

            <aside class="flex flex-col gap-4">
                <x-ui.card class="elev-md">
                    <h2 class="card-title">{{ __('Publish rates') }}</h2>
                    <p class="card-body mt-1">{{ __('Changes go live immediately across the VAT and PAYE/NSSA calculators.') }}</p>
                    <div class="mt-4 flex flex-col gap-3">
                        <x-ui.button type="submit" class="btn-block">{{ __('Save tax rates') }}</x-ui.button>
                        <x-ui.button variant="quiet" href="{{ route('tools.show', 'zimra-paye-nssa-calculator') }}" target="_blank" rel="noopener" class="btn-block">
                            {{ __('Preview PAYE Calculator') }}
                        </x-ui.button>
                        <x-ui.button variant="quiet" href="{{ route('tools.show', 'zimbabwe-vat-calculator') }}" target="_blank" rel="noopener" class="btn-block">
                            {{ __('Preview VAT Calculator') }}
                        </x-ui.button>
                    </div>
                </x-ui.card>

                @if ($hasCustomTaxRates)
                    <x-ui.card>
                        <h2 class="card-title">{{ __('Reset to bundled defaults') }}</h2>
                        <p class="card-body mt-1">{{ __('Discard custom overrides and restore the bundled ZIMRA 2026 rates.') }}</p>
                        <x-ui.button type="submit" form="reset-tax-rates-form" variant="quiet" class="btn-block mt-4">
                            {{ __('Reset tax rates') }}
                        </x-ui.button>
                    </x-ui.card>
                @endif
            </aside>
        </div>
    </form>

    @if ($hasCustomTaxRates)
        <form id="reset-tax-rates-form" method="POST" action="{{ route('admin.tools.tax-rates.reset') }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif
</x-layouts::admin>
