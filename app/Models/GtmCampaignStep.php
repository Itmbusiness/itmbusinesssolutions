<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'gtm_campaign_id',
    'step_number',
    'delay_days',
    'channel',
    'subject_template',
    'body_template',
    'whatsapp_template_name',
    'whatsapp_language',
    'is_active',
])]
class GtmCampaignStep extends Model
{
    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
            'delay_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<GtmCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(GtmCampaign::class, 'gtm_campaign_id');
    }
}
