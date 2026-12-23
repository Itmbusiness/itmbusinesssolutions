<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property list<string>|null $related_services
 * @property list<array{question: string, answer: string}>|null $faqs
 */
#[Fillable([
    'slug',
    'name',
    'short_name',
    'category',
    'icon',
    'image',
    'eyebrow',
    'lead',
    'quick_answer',
    'disclaimer',
    'last_updated',
    'seo_title',
    'meta_description',
    'related_services',
    'faqs',
    'position',
    'is_published',
    'is_indexable',
])]
class Tool extends Model
{
    protected function casts(): array
    {
        return [
            'related_services' => 'array',
            'faqs' => 'array',
            'position' => 'integer',
            'is_published' => 'boolean',
            'is_indexable' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Tool>  $query
     * @return Builder<Tool>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<Tool>  $query
     * @return Builder<Tool>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toDefinitionArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'short_name' => $this->short_name,
            'category' => $this->category,
            'icon' => $this->icon ?: 'wrench',
            'image' => $this->image,
            'eyebrow' => $this->eyebrow,
            'lead' => $this->lead,
            'quick_answer' => $this->quick_answer,
            'disclaimer' => $this->disclaimer,
            'last_updated' => $this->last_updated,
            'seo_title' => $this->seo_title,
            'meta_description' => $this->meta_description,
            'related_services' => $this->related_services ?? [],
            'faqs' => $this->faqs ?? [],
            'position' => $this->position,
            'is_published' => (bool) $this->is_published,
            'is_indexable' => (bool) $this->is_indexable,
            'updated_at' => $this->updated_at,
        ];
    }
}
