<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property CarbonInterface|null $last_inbound_at */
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
}
