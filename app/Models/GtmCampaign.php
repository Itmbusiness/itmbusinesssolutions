<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<string>|null $targeting_criteria
 * @property list<string>|null $example_targets
 * @property list<string>|null $keywords
 * @property list<string>|null $related_services
 */
#[Fillable([
    'slug',
    'name',
    'status',
    'channel',
    'market_share_percent',
    'estimated_market_size',
    'offer_pitch',
    'pain_point',
    'targeting_criteria',
    'example_targets',
    'keywords',
    'related_services',
    'daily_limit',
    'sender_name',
    'public_headline',
    'public_lead',
    'public_quick_answer',
    'public_cta_label',
    'public_published',
    'position',
])]
class GtmCampaign extends Model
{
    protected function casts(): array
    {
        return [
            'market_share_percent' => 'integer',
            'targeting_criteria' => 'array',
            'example_targets' => 'array',
            'keywords' => 'array',
            'related_services' => 'array',
            'daily_limit' => 'integer',
            'public_published' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<GtmCampaignStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(GtmCampaignStep::class)->orderBy('step_number');
    }

    /** @return HasMany<GtmProspect, $this> */
    public function prospects(): HasMany
    {
        return $this->hasMany(GtmProspect::class);
    }

    /** @return HasMany<GtmOutreachLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(GtmOutreachLog::class);
    }

    /**
     * @param  Builder<GtmCampaign>  $query
     * @return Builder<GtmCampaign>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<GtmCampaign>  $query
     * @return Builder<GtmCampaign>
     */
    public function scopePublicPublished(Builder $query): Builder
    {
        return $query->where('public_published', true);
    }

    public function sentTodayCount(): int
    {
        return $this->logs()
            ->where('status', 'sent')
            ->where('sent_at', '>=', now()->startOfDay())
            ->count();
    }
}
