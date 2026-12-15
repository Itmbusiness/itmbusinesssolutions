<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property CarbonInterface $starts_at */
#[Fillable(['consultation_service_id', 'starts_at', 'channel', 'status'])]
class ConsultationSlot extends Model
{
    public const string TIMEZONE = 'Africa/Harare';

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function startsInHarare(): CarbonInterface
    {
        return $this->starts_at->copy()->timezone(self::TIMEZONE);
    }

    /** @return BelongsTo<ConsultationService, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(ConsultationService::class, 'consultation_service_id');
    }

    /** @param Builder<ConsultationSlot> $query */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', 'available')->where('starts_at', '>', now())
            ->whereHas('service', fn ($service) => $service->where('is_published', true));
    }
}
