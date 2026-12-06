<?php

namespace App\Support;

class Money
{
    public static function format(float|int|string|null $amount, bool $decimals = true): string
    {
        return config('booking.currency_symbol') . number_format((float) $amount, $decimals ? 2 : 0);
    }
}
