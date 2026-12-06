<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    use HasOptions;

    case Scheduled = 'scheduled';
    case Delayed = 'delayed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Delayed => 'Delayed',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'primary',
            self::Delayed => 'warning',
            self::Cancelled => 'danger',
            self::Completed => 'secondary',
        };
    }

    /** Statuses a customer may still book. */
    public static function bookable(): array
    {
        return [self::Scheduled->value, self::Delayed->value];
    }
}
