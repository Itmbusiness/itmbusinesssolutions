<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** @property CarbonInterface $valid_until */
#[Fillable(['lead_id', 'user_id', 'version', 'title', 'package_slug', 'first_year_cents', 'renewal_cents', 'scope', 'valid_until', 'print_layout', 'accepted_at', 'superseded_at'])]
class ClientQuote extends Model
{
    protected function casts(): array
    {
        return ['valid_until' => 'date', 'accepted_at' => 'datetime', 'superseded_at' => 'datetime'];
    }

    public function canAccept(): bool
    {
        return $this->lead_id !== null && ! $this->accepted_at && ! $this->superseded_at
            && $this->valid_until->toDateString() >= today('Africa/Harare')->toDateString();
    }

    public function statusLabel(): string
    {
        return match (true) {
            (bool) $this->accepted_at => 'Accepted',
            (bool) $this->superseded_at => 'Superseded',
            $this->canAccept() => 'Awaiting acceptance',
            default => 'Closed',
        };
    }
}
