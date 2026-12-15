<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array{agreed_renewal_cents: int, ...} $package_snapshot
 * @property CarbonInterface $starts_on
 * @property CarbonInterface|null $renews_on
 */
#[Fillable(['lead_id', 'package_snapshot', 'starts_on', 'renews_on', 'is_active'])]
class ComplianceEngagement extends Model
{
    protected function casts(): array
    {
        return [
            'package_snapshot' => 'array',
            'starts_on' => 'date',
            'renews_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<ClientCompany, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(ClientCompany::class, 'client_company_id');
    }

    /** @return HasMany<ComplianceObligation, $this> */
    public function obligations(): HasMany
    {
        return $this->hasMany(ComplianceObligation::class);
    }
}
