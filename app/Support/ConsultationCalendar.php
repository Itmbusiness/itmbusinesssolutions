<?php

namespace App\Support;

use App\Models\ConsultationSlot;
use Illuminate\Support\Carbon;

class ConsultationCalendar
{
    public static function month(?string $value, int $monthsAhead = 6): Carbon
    {
        $today = Carbon::now(ConsultationSlot::TIMEZONE)->startOfMonth();
        if (! $value || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return $today;
        }

        $month = Carbon::createFromFormat('!Y-m', $value, ConsultationSlot::TIMEZONE);

        return $month && $month->betweenIncluded($today, $today->copy()->addMonths($monthsAhead))
            ? $month : $today;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function utcBounds(Carbon $month): array
    {
        return [
            $month->copy()->startOfMonth()->utc(),
            $month->copy()->addMonth()->startOfMonth()->utc(),
        ];
    }

    /** @return array<int, array<int, Carbon|null>> */
    public static function weeks(Carbon $month): array
    {
        $days = array_fill(0, $month->dayOfWeekIso - 1, null);
        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $days[] = $month->copy()->day($day);
        }

        return array_chunk(array_pad($days, (int) ceil(count($days) / 7) * 7, null), 7);
    }
}
