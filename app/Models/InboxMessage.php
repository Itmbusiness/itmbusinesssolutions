<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface|null $occurred_at
 */
#[Fillable(['inbox_conversation_id', 'channel', 'external_id', 'direction', 'status', 'subject', 'body', 'error', 'author_id', 'occurred_at'])]
class InboxMessage extends Model
{
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    /** @return BelongsTo<InboxConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(InboxConversation::class, 'inbox_conversation_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return HasMany<InboxAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(InboxAttachment::class);
    }
}
