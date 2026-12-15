<?php

namespace App\Models;

use App\Enums\ComplianceStatus;
use App\Enums\ComplianceType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ComplianceType $type
 * @property ComplianceStatus $status
 * @property CarbonInterface $due_on
 * @property CarbonInterface|null $records_due_on
 */
#[Fillable(['type', 'period', 'due_on', 'records_due_on', 'status', 'filed_on', 'filing_reference'])]
class ComplianceObligation extends Model
{
    protected function casts(): array
    {
        return [
            'type' => ComplianceType::class,
            'status' => ComplianceStatus::class,
            'due_on' => 'date',
            'records_due_on' => 'date',
            'filed_on' => 'date',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->status !== ComplianceStatus::Filed
            && $this->due_on->toDateString() < today('Africa/Harare')->toDateString();
    }

    /** @return BelongsTo<ComplianceEngagement, $this> */
    public function engagement(): BelongsTo
    {
        return $this->belongsTo(ComplianceEngagement::class, 'compliance_engagement_id');
    }
}
