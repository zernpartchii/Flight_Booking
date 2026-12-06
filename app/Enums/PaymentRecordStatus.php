<?php

namespace App\Enums;

/** State of a single submitted payment record. */
enum PaymentRecordStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Awaiting Verification',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::Refunded => 'Refunded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Verified => 'success',
            self::Rejected => 'danger',
            self::Refunded => 'secondary',
        };
    }
}
