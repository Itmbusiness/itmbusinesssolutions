<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['source_type', 'source_id', 'position', 'is_active'])]
class CatalogueItem extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function source(): Service|Package|null
    {
        return match ($this->source_type) {
            'service' => Service::find($this->source_id),
            'package' => Package::find($this->source_id),
            default => null,
        };
    }

    public function isShareable(): bool
    {
        $source = $this->source();

        return $this->is_active && $source !== null && $source->is_published
            && ($source instanceof Package || $source->category?->is_published);
    }

    public function price(): ?string
    {
        $source = $this->source();
        if ($source instanceof Service) {
            return $source->formattedPrice();
        }

        return $source instanceof Package && $source->pricing_lines
            ? Package::formatUsd($source->firstYearCents()).($source->hasAnnualPricing() ? ' year one' : '')
            : null;
    }

    public function publicUrl(): ?string
    {
        $source = $this->source();
        if ($source instanceof Service) {
            return route('services.show', $source);
        }

        return $source instanceof Package ? route('packages').'#package-'.$source->slug : null;
    }

    public function shareText(): ?string
    {
        if (! $this->isShareable()) {
            return null;
        }

        $source = $this->source();

        return implode("\n", array_filter([$source?->name, $this->price(), $this->publicUrl()]));
    }
}
