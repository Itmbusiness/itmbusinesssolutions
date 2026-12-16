<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Seo;
use Illuminate\View\View;

class ToolController extends Controller
{
    public function index(): View
    {
        $tools = collect($this->toolItems());

        $schema = [
            [
                '@type' => 'CollectionPage',
                'name' => 'Interactive Zimbabwe Business & Compliance Tools',
                'description' => 'Free calculators, diagnostic checklists and company name pre-checks for Zimbabwean entrepreneurs and SMEs.',
                'url' => Seo::url(route('tools.index')),
            ],
            [
                '@type' => 'ItemList',
                'itemListElement' => $tools->values()->map(fn (array $tool, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $tool['name'],
                    'url' => Seo::url(route('tools.show', $tool['slug'])),
                ])->all(),
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Interactive Tools', 'item' => Seo::url(route('tools.index'))],
                ],
            ],
        ];

        return view('pages.public.tools.index', [
            'tools' => $tools,
            'schema' => ['@context' => 'https://schema.org', '@graph' => $schema],
        ]);
    }

    public function show(string $tool): View
    {
        $items = $this->toolItems();
        $definition = $items[$tool] ?? null;

        abort_if($definition === null, 404);

        $viewName = match ($tool) {
            'company-registration-cost-calculator' => 'pages.public.tools.company-registration-cost-calculator',
            'praz-tender-readiness-check' => 'pages.public.tools.praz-tender-readiness-check',
            'company-name-search' => 'pages.public.tools.company-name-search',
            'business-structure-finder' => 'pages.public.tools.business-structure-finder',
            'company-reregistration-checker' => 'pages.public.tools.company-reregistration-checker',
            'business-licence-finder-harare' => 'pages.public.tools.business-licence-finder-harare',
            'zimra-paye-nssa-calculator' => 'pages.public.tools.zimra-paye-nssa-calculator',
            'zimbabwe-vat-calculator' => 'pages.public.tools.zimbabwe-vat-calculator',
            'zimbabwe-compliance-calendar' => 'pages.public.tools.zimbabwe-compliance-calendar',
            'corporate-bank-account-checklist-zimbabwe' => 'pages.public.tools.corporate-bank-account-checklist-zimbabwe',
            default => abort(404),
        };

        $relatedSlugs = is_array($definition['related_services'] ?? null) ? $definition['related_services'] : [];

        $relatedServices = Service::published()
            ->whereIn('slug', $relatedSlugs)
            ->with('category')
            ->get()
            ->sortBy(fn (Service $service) => array_search($service->slug, $relatedSlugs, true))
            ->values();

        $whatsappDigits = preg_replace('/\D/', '', (string) Setting::get('contact.whatsapp')) ?: '';

        $extraData = match ($tool) {
            'company-registration-cost-calculator' => [
                'estimatorConfig' => $this->buildCostEstimatorConfig(),
            ],
            'zimra-paye-nssa-calculator', 'zimbabwe-vat-calculator' => [
                'taxRates' => $this->loadTaxRatesConfig(),
            ],
            'praz-tender-readiness-check' => [
                'tenderPackage' => Package::published()->where('slug', 'tender-ready')->first(),
                'serviceUrls' => Service::published()
                    ->whereIn('slug', [
                        'private-limited-company-registration',
                        'company-re-registration',
                        'tin-tax-clearance',
                        'nssa-compliance-certificate',
                        'praz-registration',
                        'company-profile-design',
                    ])
                    ->get()
                    ->mapWithKeys(fn (Service $s) => [$s->slug => [
                        'name' => $s->name,
                        'url' => route('services.show', $s),
                        'price' => $s->formattedPrice(),
                    ]])
                    ->all(),
            ],
            default => [],
        };

        return view($viewName, [
            'tool' => $definition,
            'relatedServices' => $relatedServices,
            'siblingTools' => collect($items)->reject(fn (array $item) => $item['slug'] === $tool)->values(),
            'whatsappDigits' => $whatsappDigits,
            'quoteUrl' => route('quote.create'),
            'schema' => $this->schema($definition),
            ...$extraData,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadTaxRatesConfig(): array
    {
        $raw = file_get_contents(resource_path('data/tools/tax-rates.json'));
        /** @var array<string, mixed> $config */
        $config = is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : [];

        return $config;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function toolItems(): array
    {
        $configured = config('tools.items', []);

        return is_array($configured) ? $configured : [];
    }

    /**
     * Loads the editable JSON config for the Separated-Fee Cost Estimator and
     * reconciles ITM professional fees directly from the live `services` table
     * so prices never drift from `/admin/services`.
     *
     * @return array<string, mixed>
     */
    private function buildCostEstimatorConfig(): array
    {
        $raw = file_get_contents(resource_path('data/tools/cost-estimator.json'));
        /** @var array<string, mixed> $config */
        $config = is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : [];

        $entities = is_array($config['entities'] ?? null) ? $config['entities'] : [];
        $addons = is_array($config['addons'] ?? null) ? $config['addons'] : [];

        $slugs = collect([...$entities, ...$addons])
            ->pluck('service_slug')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $services = Service::published()
            ->whereIn('slug', $slugs)
            ->get()
            ->keyBy('slug');

        $hydrate = static function (array $item) use ($services): array {
            $slug = $item['service_slug'] ?? null;
            /** @var Service|null $service */
            $service = is_string($slug) ? $services->get($slug) : null;

            $professionalFeeUsd = $service?->price_cents !== null
                ? round($service->price_cents / 100, 2)
                : ($item['fallback_professional_fee_usd'] ?? 0);

            return [
                ...$item,
                'professional_fee_usd' => $professionalFeeUsd,
                'price_is_starting' => $service?->price_cents !== null
                    ? (bool) $service->price_is_starting
                    : (bool) ($item['price_is_starting'] ?? false),
                'service_url' => $service ? route('services.show', $service) : null,
            ];
        };

        $config['entities'] = array_map($hydrate, $entities);
        $config['addons'] = array_map($hydrate, $addons);

        return $config;
    }

    /**
     * @param  array<string, mixed>  $tool
     * @return array<string, mixed>
     */
    private function schema(array $tool): array
    {
        $toolUrl = Seo::url(route('tools.show', $tool['slug']));

        $graph = [
            [
                '@type' => 'WebApplication',
                'name' => $tool['name'],
                'description' => $tool['meta_description'],
                'url' => $toolUrl,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'All',
                'isAccessibleForFree' => true,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
                'provider' => [
                    '@type' => 'ProfessionalService',
                    'name' => config('app.name'),
                    '@id' => Seo::url(url('/')).'#organization',
                    'url' => Seo::url(url('/')),
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => Seo::url(route('home'))],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Interactive Tools', 'item' => Seo::url(route('tools.index'))],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $tool['name'], 'item' => $toolUrl],
                ],
            ],
        ];

        if (! empty($tool['faqs']) && is_array($tool['faqs'])) {
            $graph[] = [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $faq) => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $tool['faqs']),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
