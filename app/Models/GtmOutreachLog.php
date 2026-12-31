<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $sent_at
 */
#[Fillable([
    'gtm_campaign_id',
    'gtm_prospect_id',
    'gtm_campaign_step_id',
    'step_number',
    'channel',
    'subject',
    'body',
    'status',
    'external_id',
    'error',
    'sent_by',
    'sent_at',
])]
class GtmOutreachLog extends Model
{
    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<GtmCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(GtmCampaign::class, 'gtm_campaign_id');
    }

    /** @return BelongsTo<GtmProspect, $this> */
    public function prospect(): BelongsTo
    {
        return $this->belongsTo(GtmProspect::class, 'gtm_prospect_id');
    }

    /** @return BelongsTo<GtmCampaignStep, $this> */
    public function step(): BelongsTo
    {
        return $this->belongsTo(GtmCampaignStep::class, 'gtm_campaign_step_id');
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
