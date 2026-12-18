<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['inbox_message_id', 'disk', 'path', 'filename', 'mime_type', 'size_bytes'])]
class InboxAttachment extends Model
{
    /** @return BelongsTo<InboxMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(InboxMessage::class, 'inbox_message_id');
    }
}
