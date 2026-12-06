<?php

namespace App\Enums;

/** Payment state of a booking as a whole. */
enum PaymentStatus: string
{
    use HasOptions;

    case Unpaid = 'unpaid';
    case ForVerification = 'for_verification';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Payment Pending',
            self::ForVerification => 'Verifying Payment',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::ForVerification => 'info',
            self::Paid => 'success',
            self::Refunded => 'secondary',
        };
    }
}
