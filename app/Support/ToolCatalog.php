<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Tool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ToolCatalog
{
    public const TAX_RATES_SETTING = 'tools.tax_rates';

    public const COST_ESTIMATOR_SETTING = 'tools.cost_estimator';

    /**
     * Synchronises any newly added code-defined tools into the database and returns all tools ordered.
     *
     * @return Collection<int, Tool>
     */
    public function all(): Collection
    {
        $this->ensureSeededFromConfig();

        return Tool::query()->ordered()->get();
    }

    /**
     * Returns published tools keyed by slug in the array structure expected by public tool views.
     * Falls back to `config('tools.items')` cleanly if the table has not been migrated yet.
     *
     * @return array<string, array<string, mixed>>
     */
    public function publishedItems(): array
    {
        if (! Schema::hasTable('tools')) {
            $configured = config('tools.items', []);

            return is_array($configured) ? $configured : [];
        }

        $this->ensureSeededFromConfig();

        $items = [];
        foreach (Tool::query()->published()->ordered()->get() as $tool) {
            $items[$tool->slug] = $tool->toDefinitionArray();
        }

        return $items;
    }

    /**
     * Top published tools for the homepage interactive tools strip.
     *
     * @return list<array<string, mixed>>
     */
    public function featuredForHome(int $limit = 3): array
    {
        return array_slice(array_values($this->publishedItems()), 0, max(0, $limit));
    }

    /**
     * Effective ZIMRA PAYE / NSSA / VAT calculator config (DB override if saved, else bundled JSON).
     *
     * @return array<string, mixed>
     */
    public function taxRatesConfig(): array
    {
        $defaults = $this->defaultTaxRatesConfig();
        $saved = Setting::get(self::TAX_RATES_SETTING);

        if (! is_string($saved) || trim($saved) === '') {
            return $defaults;
        }

        $decoded = json_decode($saved, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $decoded);
    }

    public function hasCustomTaxRates(): bool
    {
        $saved = Setting::get(self::TAX_RATES_SETTING);

        return is_string($saved) && trim($saved) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultTaxRatesConfig(): array
    {
        $raw = file_get_contents(resource_path('data/tools/tax-rates.json'));
        /** @var array<string, mixed> $config */
        $config = is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : [];

        return $config;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function saveTaxRatesConfig(array $config): void
    {
        Setting::put(
            self::TAX_RATES_SETTING,
            json_encode($config, JSON_THROW_ON_ERROR),
            'tools',
        );
    }

    public function resetTaxRatesConfig(): void
    {
        Setting::query()->find(self::TAX_RATES_SETTING)?->delete();
    }

    /**
     * Effective Cost Estimator config (statutory notes, fallback fees, turnarounds).
     *
     * @return array<string, mixed>
     */
    public function costEstimatorConfig(): array
    {
        $defaults = $this->defaultCostEstimatorConfig();
        $saved = Setting::get(self::COST_ESTIMATOR_SETTING);

        if (! is_string($saved) || trim($saved) === '') {
            return $defaults;
        }

        $decoded = json_decode($saved, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        return [
            ...$defaults,
            ...$decoded,
            'entities' => is_array($decoded['entities'] ?? null) ? $decoded['entities'] : ($defaults['entities'] ?? []),
            'addons' => is_array($decoded['addons'] ?? null) ? $decoded['addons'] : ($defaults['addons'] ?? []),
        ];
    }

    public function hasCustomCostEstimator(): bool
    {
        $saved = Setting::get(self::COST_ESTIMATOR_SETTING);

        return is_string($saved) && trim($saved) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultCostEstimatorConfig(): array
    {
        $raw = file_get_contents(resource_path('data/tools/cost-estimator.json'));
        /** @var array<string, mixed> $config */
        $config = is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : [];

        return $config;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function saveCostEstimatorConfig(array $config): void
    {
        Setting::put(
            self::COST_ESTIMATOR_SETTING,
            json_encode($config, JSON_THROW_ON_ERROR),
            'tools',
        );
    }

    public function resetCostEstimatorConfig(): void
    {
        Setting::query()->find(self::COST_ESTIMATOR_SETTING)?->delete();
    }

    private function ensureSeededFromConfig(): void
    {
        if (! Schema::hasTable('tools')) {
            return;
        }

        $configured = config('tools.items', []);
        if (! is_array($configured) || $configured === []) {
            return;
        }

        $existing = Tool::query()->pluck('slug')->all();
        $missing = array_diff(array_keys($configured), $existing);
        if ($missing === []) {
            return;
        }

        $position = (int) Tool::query()->max('position');

        foreach ($missing as $slug) {
            $item = $configured[$slug] ?? null;
            if (! is_array($item)) {
                continue;
            }

            $position++;

            Tool::query()->create([
                'slug' => is_string($item['slug'] ?? null) && $item['slug'] !== '' ? $item['slug'] : (string) $slug,
                'name' => (string) ($item['name'] ?? $slug),
                'short_name' => (string) ($item['short_name'] ?? $item['name'] ?? $slug),
                'category' => (string) ($item['category'] ?? 'Business Tools'),
                'icon' => (string) ($item['icon'] ?? 'wrench'),
                'image' => isset($item['image']) ? (string) $item['image'] : null,
                'eyebrow' => isset($item['eyebrow']) ? (string) $item['eyebrow'] : null,
                'lead' => (string) ($item['lead'] ?? ''),
                'quick_answer' => isset($item['quick_answer']) ? (string) $item['quick_answer'] : null,
                'disclaimer' => isset($item['disclaimer']) ? (string) $item['disclaimer'] : null,
                'last_updated' => isset($item['last_updated']) ? (string) $item['last_updated'] : null,
                'seo_title' => isset($item['seo_title']) ? (string) $item['seo_title'] : null,
                'meta_description' => isset($item['meta_description']) ? (string) $item['meta_description'] : null,
                'related_services' => array_values(is_array($item['related_services'] ?? null) ? $item['related_services'] : []),
                'faqs' => array_values(is_array($item['faqs'] ?? null) ? $item['faqs'] : []),
                'position' => $position,
                'is_published' => true,
                'is_indexable' => true,
            ]);
        }
    }
}
