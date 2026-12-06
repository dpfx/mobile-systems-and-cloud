<?php

namespace App\Enums;

/**
 * Where a report stands (finding Q2). Every report starts as open; only the
 * facility team changes the status.
 */
enum ReportStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
        };
    }
}
