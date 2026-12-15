<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $summary
 * @property string|null $body
 * @property array<int, string>|null $includes
 * @property array<int, array{label: string, billing: string, amount_cents: int}>|null $pricing_lines
 * @property bool $is_published
 * @property int $position
 */
#[Fillable(['slug', 'name', 'summary', 'body', 'includes', 'pricing_lines', 'is_published', 'position'])]
class Package extends Model
{
    public const FLAGSHIP_SLUG = 'pvt-ltd-launch-and-compliance';

    protected function casts(): array
    {
        return [
            'includes' => 'array',
            'pricing_lines' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function firstYearCents(): int
    {
        return array_sum(array_column($this->pricing_lines ?? [], 'amount_cents'));
    }

    public function renewalCents(): int
    {
        return collect($this->pricing_lines ?? [])->where('billing', 'annual')->sum('amount_cents');
    }

    public function hasAnnualPricing(): bool
    {
        return collect($this->pricing_lines ?? [])->contains('billing', 'annual');
    }

    /** @return array<string, mixed> */
    public function offerSnapshot(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'summary' => $this->summary,
            'includes' => $this->includes,
            'pricing_lines' => $this->pricing_lines,
            'first_year_cents' => $this->pricing_lines ? $this->firstYearCents() : null,
            'renewal_cents' => $this->pricing_lines ? $this->renewalCents() : null,
        ];
    }

    public function offerVersion(): string
    {
        return hash('sha256', json_encode($this->offerSnapshot(), JSON_THROW_ON_ERROR));
    }

    public static function formatUsd(int $cents): string
    {
        return 'US$'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @param Builder<$this> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @param Builder<$this> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }
}
