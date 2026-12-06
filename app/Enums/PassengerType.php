<?php

namespace App\Enums;

enum PassengerType: string
{
    use HasOptions;

    case Adult = 'adult';
    case Child = 'child';
    case Infant = 'infant';

    public function label(): string
    {
        return match ($this) {
            self::Adult => 'Adult',
            self::Child => 'Child',
            self::Infant => 'Infant',
        };
    }

    public function ageRule(): string
    {
        return match ($this) {
            self::Adult => '12+ years',
            self::Child => '2–11 years',
            self::Infant => 'Under 2 years, on lap',
        };
    }
}
