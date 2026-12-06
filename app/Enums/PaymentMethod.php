<?php

namespace App\Enums;

enum PaymentMethod: string
{
    use HasOptions;

    case GCash = 'gcash';
    case BankTransfer = 'bank_transfer';
    case OverTheCounter = 'over_the_counter';

    public function label(): string
    {
        return match ($this) {
            self::GCash => 'GCash',
            self::BankTransfer => 'Bank Transfer',
            self::OverTheCounter => 'Over the Counter',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::GCash => 'bi-phone',
            self::BankTransfer => 'bi-bank',
            self::OverTheCounter => 'bi-shop',
        };
    }
}
