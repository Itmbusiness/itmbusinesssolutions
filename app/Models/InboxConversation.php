<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property CarbonInterface|null $last_message_at
 * @property CarbonInterface|null $last_inbound_at
 */
#[Fillable(['channel', 'external_key', 'contact_name', 'contact_email', 'contact_phone', 'lead_id', 'assigned_to', 'status', 'last_message_at', 'last_inbound_at'])]
class InboxConversation extends Model
{
    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'last_inbound_at' => 'datetime'];
    }

    /** @return HasMany<InboxMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(InboxMessage::class);
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function displayName(): string
    {
        return $this->contact_name
            ?: ($this->contact_email
                ?: ($this->contact_phone
                    ?: $this->external_key));
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->displayName())) ?: [];
        $letters = collect($words)
            ->filter(fn (string $word): bool => $word !== '')
            ->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr(preg_replace('/^[^a-zA-Z0-9]+/', '', $word) ?: $word, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'IT';
    }

    public function isSocialChannel(): bool
    {
        return in_array($this->channel, ['whatsapp', 'messenger', 'instagram'], true);
    }

    /**
     * Hours remaining inside Meta's 24-hour customer care reply window.
     * Returns null for non-social channels (email, website), 0 when expired.
     */
    public function replyWindowHoursRemaining(): ?int
    {
        if (! $this->isSocialChannel()) {
            return null;
        }

        if (! $this->last_inbound_at) {
            return 0;
        }

        $expiresAt = $this->last_inbound_at->copy()->addHours(24);
        if ($expiresAt->isPast()) {
            return 0;
        }

        return max(1, (int) ceil(now()->diffInMinutes($expiresAt) / 60));
    }
}
