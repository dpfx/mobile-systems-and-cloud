<?php

namespace App\Enums;

/**
 * How urgent a fault is. The reporter gives one, the AI may suggest one, and
 * the facility team sets the final one (finding Q2). The database refuses any
 * other value (finding Q3).
 */
enum Priority: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    /**
     * The text values, e.g. for the schema of the AI's answer.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
