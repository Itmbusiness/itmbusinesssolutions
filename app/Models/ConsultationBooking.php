<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property ConsultationStatus $status */
#[Fillable(['consultation_slot_id', 'user_id', 'reference', 'name', 'email', 'phone', 'topic', 'service_snapshot', 'status', 'joining_details', 'consent_at'])]
class ConsultationBooking extends Model
{
    protected function casts(): array
    {
        return [
            'service_snapshot' => 'array',
            'status' => ConsultationStatus::class,
            'consent_at' => 'datetime',
        ];
    }

    /** @return list<ConsultationStatus> */
    public function availableTransitions(): array
    {
        return match ($this->status) {
            ConsultationStatus::Requested => $this->slot->starts_at->isFuture()
                ? [ConsultationStatus::Confirmed, ConsultationStatus::Cancelled]
                : [ConsultationStatus::Cancelled],
            ConsultationStatus::Confirmed => $this->slot->starts_at->isPast()
                ? [ConsultationStatus::Completed, ConsultationStatus::Cancelled]
                : [ConsultationStatus::Cancelled],
            default => [],
        };
    }

    /** @return BelongsTo<ConsultationSlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(ConsultationSlot::class, 'consultation_slot_id');
    }
}
