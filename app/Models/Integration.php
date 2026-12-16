<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores owner-managed external connector credentials encrypted at rest
 * using Laravel's `encrypted:array` cast (AES-256-CBC via APP_KEY).
 *
 * @property string $key
 * @property bool $enabled
 * @property array<string, mixed>|null $settings
 * @property CarbonInterface|null $last_tested_at
 * @property string|null $last_test_status
 * @property string|null $last_test_message
 */
#[Fillable(['key', 'enabled', 'settings', 'last_tested_at', 'last_test_status', 'last_test_message'])]
class Integration extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'settings' => 'encrypted:array',
            'last_tested_at' => 'datetime',
        ];
    }
}
