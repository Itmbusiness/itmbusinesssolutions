<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface|null $synced_at
 */
#[Fillable([
    'external_id',
    'name',
    'language',
    'category',
    'status',
    'header_text',
    'body_text',
    'footer_text',
    'parameter_count',
    'synced_at',
])]
class WhatsappTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'parameter_count' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<WhatsappTemplate>  $query
     * @return Builder<WhatsappTemplate>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'APPROVED');
    }

    /**
     * @param  Builder<WhatsappTemplate>  $query
     * @return Builder<WhatsappTemplate>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name')->orderBy('language');
    }

    public static function detectParameterCount(string $bodyText): int
    {
        if (preg_match_all('/\{\{(\d+)\}\}/', $bodyText, $matches) === 0 || empty($matches[1])) {
            return 0;
        }

        $max = 0;
        foreach ($matches[1] as $index) {
            $num = (int) $index;
            if ($num > $max) {
                $max = $num;
            }
        }

        return min($max, 10);
    }

    /**
     * Render the exact human-readable preview/log text after substituting {{1}}, {{2}}, ...
     *
     * @param  list<string>  $parameters
     */
    public function renderBody(array $parameters = []): string
    {
        $body = $this->body_text;

        foreach ($parameters as $idx => $value) {
            $placeholder = '{{'.($idx + 1).'}}';
            $body = str_replace($placeholder, $value, $body);
        }

        $parts = array_filter([
            $this->header_text,
            $body,
            $this->footer_text,
        ], fn (?string $part): bool => $part !== null && trim($part) !== '');

        return implode("\n\n", $parts);
    }

    /**
     * Compact array passed to Alpine in the inbox composer.
     *
     * @return array<string, mixed>
     */
    public function toComposerArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'language' => $this->language,
            'category' => $this->category,
            'header_text' => $this->header_text,
            'body_text' => $this->body_text,
            'footer_text' => $this->footer_text,
            'parameter_count' => $this->parameter_count,
        ];
    }
}
