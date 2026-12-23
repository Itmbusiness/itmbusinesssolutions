<?php

namespace App\Models;

use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable(['source_type', 'source_id', 'position', 'is_active', 'description', 'image_path'])]
class CatalogueItem extends Model
{
    private Service|Package|null $resolvedSource = null;

    private bool $sourceResolved = false;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function source(): Service|Package|null
    {
        if ($this->sourceResolved) {
            return $this->resolvedSource;
        }

        $this->sourceResolved = true;

        return $this->resolvedSource = match ($this->source_type) {
            'service' => Service::with('category')->find($this->source_id),
            'package' => Package::find($this->source_id),
            default => null,
        };
    }

    /** @param Collection<int, self> $items */
    public static function primeSources(Collection $items): void
    {
        $services = Service::with('category')->whereIn('id', $items->where('source_type', 'service')->pluck('source_id'))->get()->keyBy('id');
        $packages = Package::whereIn('id', $items->where('source_type', 'package')->pluck('source_id'))->get()->keyBy('id');

        foreach ($items as $item) {
            $item->resolvedSource = $item->source_type === 'service' ? $services->get($item->source_id) : $packages->get($item->source_id);
            $item->sourceResolved = true;
        }
    }

    public function categoryLabel(): string
    {
        $source = $this->source();

        return $source instanceof Service ? $source->category->name : 'Package';
    }

    public function groupKey(): string
    {
        $source = $this->source();

        return $source instanceof Service ? $source->category->slug : 'package';
    }

    public function displayDescription(): ?string
    {
        $source = $this->source();

        return filled($this->description) ? $this->description : $source?->summary;
    }

    public function imageUrl(): string
    {
        if ($this->image_path && preg_match('~^images/uploads/catalogue/[a-zA-Z0-9]{40}\.webp$~', $this->image_path)) {
            return asset($this->image_path);
        }

        return asset(PublicMedia::path($this->groupKey()) ?? 'images/itm-logo.webp');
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

        return implode("\n", array_filter([$source?->name, $this->price(), Str::limit((string) $this->displayDescription(), 220), $this->publicUrl()]));
    }
}
