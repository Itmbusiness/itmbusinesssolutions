<?php

namespace App\Enums;

enum ComplianceStatus: string
{
    case Upcoming = 'upcoming';
    case WaitingForRecords = 'waiting_for_records';
    case Preparing = 'preparing';
    case Reviewing = 'reviewing';
    case Filed = 'filed';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::WaitingForRecords => 'Waiting for your records',
            self::Preparing => 'In preparation',
            self::Reviewing => 'Ready for review',
            self::Filed => 'Filed',
        };
    }
}
