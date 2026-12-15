<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'duration_minutes', 'price_cents', 'is_published'])]
class ConsultationService extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @return HasMany<ConsultationSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(ConsultationSlot::class);
    }

    /** @return array{name: string, duration_minutes: int, price_cents: int} */
    public function snapshot(): array
    {
        return [
            'name' => $this->name,
            'duration_minutes' => $this->duration_minutes,
            'price_cents' => $this->price_cents,
        ];
    }

    public function snapshotKey(): string
    {
        return hash('sha256', json_encode($this->snapshot(), JSON_THROW_ON_ERROR));
    }
}
