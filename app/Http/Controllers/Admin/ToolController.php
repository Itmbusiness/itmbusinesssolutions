<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Tool;
use App\Support\PublicMedia;
use App\Support\ToolCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ToolController extends Controller
{
    /** @var array<string, string> */
    private const ICON_OPTIONS = [
        'calculator' => 'Calculator',
        'clipboard-text' => 'Clipboard / Checklist',
        'magnifying-glass' => 'Search / Pre-Check',
        'scales' => 'Scales / Comparison',
        'calendar-check' => 'Compliance Calendar',
        'receipt' => 'Receipt / VAT',
        'percent' => 'Percent / PAYE & NSSA',
        'storefront' => 'Storefront / Licensing',
        'folder-open' => 'Folder / Documents',
        'wrench' => 'Wrench / General Tool',
        'briefcase' => 'Briefcase / Business',
        'file-text' => 'Document / Guide',
    ];

    public function index(ToolCatalog $catalog): View
    {
        $tools = $catalog->all();
        $taxRates = $catalog->taxRatesConfig();

        return view('pages.admin.tools.index', [
            'tools' => $tools,
            'publishedCount' => $tools->where('is_published', true)->count(),
            'hiddenCount' => $tools->where('is_published', false)->count(),
            'taxRatesVersion' => (string) ($taxRates['version'] ?? 'Default'),
            'hasCustomTaxRates' => $catalog->hasCustomTaxRates(),
            'vatRatePercent' => round(((float) data_get($taxRates, 'vat.standard_rate', 0.155)) * 100, 2),
        ]);
    }

    public function toggle(Tool $tool): RedirectResponse
    {
        $tool->update(['is_published' => ! $tool->is_published]);

        return back()->with(
            'status',
            $tool->is_published
                ? sprintf('%s is now published on the public site.', $tool->name)
                : sprintf('%s has been hidden from the public site.', $tool->name),
        );
    }

    public function edit(Tool $tool, ToolCatalog $catalog): View
    {
        $services = Service::query()->ordered()->get(['id', 'slug', 'name', 'is_published']);
        $isCostEstimator = $tool->slug === 'company-registration-cost-calculator';

        return view('pages.admin.tools.form', [
            'tool' => $tool,
            'services' => $services,
            'iconOptions' => self::ICON_OPTIONS,
            'imageSubjects' => PublicMedia::SUBJECTS,
            'isCostEstimator' => $isCostEstimator,
            'costEstimator' => $isCostEstimator ? $catalog->costEstimatorConfig() : null,
            'hasCustomCostEstimator' => $isCostEstimator && $catalog->hasCustomCostEstimator(),
        ]);
    }

    public function update(Request $request, Tool $tool, ToolCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:120'],
            'icon' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'image' => ['nullable', 'string', Rule::in(array_keys(PublicMedia::SUBJECTS))],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'lead' => ['required', 'string', 'max:1000'],
            'quick_answer' => ['nullable', 'string', 'max:4000'],
            'disclaimer' => ['nullable', 'string', 'max:2000'],
            'last_updated' => ['nullable', 'string', 'max:80'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'position' => ['required', 'integer', 'min:0', 'max:65535'],
            'related_services' => ['nullable', 'array'],
            'related_services.*' => ['string', 'exists:services,slug'],
            'faqs' => ['nullable', 'array', 'max:20'],
            'faqs.*.question' => ['nullable', 'string', 'max:300'],
            'faqs.*.answer' => ['nullable', 'string', 'max:2000'],
            'estimator_entities' => ['nullable', 'array'],
            'estimator_entities.*.statutory_fee_usd' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'estimator_entities.*.statutory_note' => ['nullable', 'string', 'max:500'],
            'estimator_entities.*.turnaround' => ['nullable', 'string', 'max:255'],
            'estimator_addons' => ['nullable', 'array'],
            'estimator_addons.*.statutory_fee_usd' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'estimator_addons.*.statutory_note' => ['nullable', 'string', 'max:500'],
        ]);

        $faqs = [];
        foreach (is_array($validated['faqs'] ?? null) ? $validated['faqs'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $faqs[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        $tool->update([
            'name' => $validated['name'],
            'short_name' => $validated['short_name'],
            'category' => $validated['category'],
            'icon' => $validated['icon'],
            'image' => $validated['image'] ?? null,
            'eyebrow' => $validated['eyebrow'] ?? null,
            'lead' => $validated['lead'],
            'quick_answer' => $validated['quick_answer'] ?? null,
            'disclaimer' => $validated['disclaimer'] ?? null,
            'last_updated' => $validated['last_updated'] ?? null,
            'seo_title' => $validated['seo_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'position' => (int) $validated['position'],
            'related_services' => array_values(array_unique($validated['related_services'] ?? [])),
            'faqs' => $faqs,
            'is_published' => $request->boolean('is_published'),
            'is_indexable' => $request->boolean('is_indexable'),
        ]);

        if (
            $tool->slug === 'company-registration-cost-calculator'
            && ($request->has('estimator_entities') || $request->has('estimator_addons'))
        ) {
            $this->saveEstimatorOverrides(
                $catalog,
                is_array($validated['estimator_entities'] ?? null) ? $validated['estimator_entities'] : [],
                is_array($validated['estimator_addons'] ?? null) ? $validated['estimator_addons'] : [],
            );
        }

        return back()->with('status', 'Tool saved.');
    }

    public function resetEstimator(Tool $tool, ToolCatalog $catalog): RedirectResponse
    {
        abort_unless($tool->slug === 'company-registration-cost-calculator', 404);

        $catalog->resetCostEstimatorConfig();

        return back()->with('status', 'Cost estimator statutory notes and turnarounds reset to defaults.');
    }

    public function editTaxRates(ToolCatalog $catalog): View
    {
        return view('pages.admin.tools.tax-rates', [
            'taxRates' => $catalog->taxRatesConfig(),
            'hasCustomTaxRates' => $catalog->hasCustomTaxRates(),
        ]);
    }

    public function updateTaxRates(Request $request, ToolCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:40'],
            'source_note' => ['required', 'string', 'max:1000'],
            'aids_levy_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'medical_aid_credit_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'nssa_employee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'nssa_employer_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'nssa_ceiling_usd' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'nssa_ceiling_zig' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'vat_standard_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_legacy_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_mandatory_threshold_usd' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'vat_approaching_threshold_usd' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'vat_mandatory_threshold_zig' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'vat_approaching_threshold_zig' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'usd_brackets' => ['required', 'array', 'min:1', 'max:12'],
            'usd_brackets.*.min' => ['required', 'numeric', 'min:0'],
            'usd_brackets.*.max' => ['nullable', 'numeric', 'min:0'],
            'usd_brackets.*.rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'usd_brackets.*.deduct' => ['required', 'numeric', 'min:0'],
            'zig_brackets' => ['required', 'array', 'min:1', 'max:12'],
            'zig_brackets.*.min' => ['required', 'numeric', 'min:0'],
            'zig_brackets.*.max' => ['nullable', 'numeric', 'min:0'],
            'zig_brackets.*.rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'zig_brackets.*.deduct' => ['required', 'numeric', 'min:0'],
        ]);

        $config = [
            'version' => trim($validated['version']),
            'source_note' => trim($validated['source_note']),
            'aids_levy_rate' => round(((float) $validated['aids_levy_percent']) / 100, 6),
            'medical_aid_credit_rate' => round(((float) $validated['medical_aid_credit_percent']) / 100, 6),
            'nssa' => [
                'employee_rate' => round(((float) $validated['nssa_employee_percent']) / 100, 6),
                'employer_rate' => round(((float) $validated['nssa_employer_percent']) / 100, 6),
                'ceiling_usd' => (float) $validated['nssa_ceiling_usd'],
                'ceiling_zig' => (float) $validated['nssa_ceiling_zig'],
            ],
            'paye_monthly_brackets' => [
                'USD' => $this->normalizeBrackets($validated['usd_brackets']),
                'ZiG' => $this->normalizeBrackets($validated['zig_brackets']),
            ],
            'vat' => [
                'standard_rate' => round(((float) $validated['vat_standard_percent']) / 100, 6),
                'legacy_rate' => round(((float) $validated['vat_legacy_percent']) / 100, 6),
                'mandatory_threshold_usd' => (float) $validated['vat_mandatory_threshold_usd'],
                'approaching_threshold_usd' => (float) $validated['vat_approaching_threshold_usd'],
                'mandatory_threshold_zig' => (float) $validated['vat_mandatory_threshold_zig'],
                'approaching_threshold_zig' => (float) $validated['vat_approaching_threshold_zig'],
            ],
        ];

        $catalog->saveTaxRatesConfig($config);

        return back()->with('status', 'ZIMRA PAYE, NSSA and VAT rates saved.');
    }

    public function resetTaxRates(ToolCatalog $catalog): RedirectResponse
    {
        $catalog->resetTaxRatesConfig();

        return back()->with('status', 'Tax & NSSA rates reset to bundled defaults.');
    }

    /**
     * @param  array<string, array<string, mixed>>  $entityOverrides
     * @param  array<string, array<string, mixed>>  $addonOverrides
     */
    private function saveEstimatorOverrides(ToolCatalog $catalog, array $entityOverrides, array $addonOverrides): void
    {
        $config = $catalog->costEstimatorConfig();

        $entities = [];
        foreach ((array) ($config['entities'] ?? []) as $entity) {
            if (! is_array($entity)) {
                continue;
            }
            $id = (string) ($entity['id'] ?? '');
            $override = $entityOverrides[$id] ?? null;
            if (is_array($override)) {
                $fee = $override['statutory_fee_usd'] ?? null;
                $entity['statutory_fee_usd'] = ($fee === null || $fee === '') ? null : (float) $fee;
                if (array_key_exists('statutory_note', $override)) {
                    $entity['statutory_note'] = trim((string) $override['statutory_note']);
                }
                if (array_key_exists('turnaround', $override)) {
                    $entity['turnaround'] = trim((string) $override['turnaround']);
                }
            }
            $entities[] = $entity;
        }

        $addons = [];
        foreach ((array) ($config['addons'] ?? []) as $addon) {
            if (! is_array($addon)) {
                continue;
            }
            $id = (string) ($addon['id'] ?? '');
            $override = $addonOverrides[$id] ?? null;
            if (is_array($override)) {
                $fee = $override['statutory_fee_usd'] ?? null;
                $addon['statutory_fee_usd'] = ($fee === null || $fee === '') ? null : (float) $fee;
                if (array_key_exists('statutory_note', $override)) {
                    $addon['statutory_note'] = trim((string) $override['statutory_note']);
                }
            }
            $addons[] = $addon;
        }

        $config['entities'] = $entities;
        $config['addons'] = $addons;

        $catalog->saveCostEstimatorConfig($config);
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{min: float, max: float|null, rate: float, deduct: float}>
     */
    private function normalizeBrackets(array $rows): array
    {
        $normalized = [];

        foreach ($rows as $row) {
            $max = $row['max'] ?? null;

            $normalized[] = [
                'min' => (float) $row['min'],
                'max' => ($max === null || $max === '') ? null : (float) $max,
                'rate' => round(((float) $row['rate_percent']) / 100, 6),
                'deduct' => (float) $row['deduct'],
            ];
        }

        usort($normalized, fn (array $a, array $b): int => $a['min'] <=> $b['min']);

        return $normalized;
    }
}
