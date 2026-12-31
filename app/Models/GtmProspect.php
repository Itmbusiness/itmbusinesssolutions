<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property CarbonInterface|null $next_send_at
 * @property CarbonInterface|null $last_contacted_at
 * @property CarbonInterface|null $replied_at
 * @property CarbonInterface|null $unsubscribed_at
 */
#[Fillable([
    'gtm_campaign_id',
    'company_name',
    'domain',
    'website_url',
    'company_description',
    'location',
    'country_code',
    'company_size',
    'monthly_traffic',
    'contact_name',
    'job_title',
    'email',
    'phone',
    'linkedin_url',
    'source',
    'status',
    'current_step',
    'next_send_at',
    'last_contacted_at',
    'replied_at',
    'unsubscribed_at',
    'unsubscribe_token',
    'custom_subject',
    'custom_body',
    'notes',
    'lead_id',
    'inbox_conversation_id',
])]
class GtmProspect extends Model
{
    protected static function booted(): void
    {
        static::creating(function (GtmProspect $prospect): void {
            if (! filled($prospect->unsubscribe_token)) {
                $prospect->unsubscribe_token = Str::random(48);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'company_size' => 'integer',
            'current_step' => 'integer',
            'next_send_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'replied_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<GtmCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(GtmCampaign::class, 'gtm_campaign_id');
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<InboxConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(InboxConversation::class, 'inbox_conversation_id');
    }

    /** @return HasMany<GtmOutreachLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(GtmOutreachLog::class)->latest('sent_at');
    }

    public function displayName(): string
    {
        return $this->contact_name ?: $this->company_name;
    }

    public function firstName(): string
    {
        if (! filled($this->contact_name)) {
            return 'there';
        }

        $parts = preg_split('/\s+/', trim((string) $this->contact_name)) ?: [];

        return $parts[0] ?? 'there';
    }

    public function isOptedOut(): bool
    {
        return $this->status === 'unsubscribed' || $this->unsubscribed_at !== null;
    }

    public function canBeMessaged(): bool
    {
        return ! in_array($this->status, ['unsubscribed', 'bounced', 'replied', 'converted'], true);
    }

    public function normalizedPhoneDigits(): string
    {
        return preg_replace('/\D+/', '', (string) $this->phone) ?? '';
    }
}
