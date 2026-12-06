<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class ReferenceGenerator
{
    // No 0/O or 1/I so references are easy to read over the phone.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @param  class-string<Model>  $model */
    public static function make(string $prefix, string $model, int $length = 6): string
    {
        do {
            $code = $prefix;
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while ($model::where('reference', $code)->exists());

        return $code;
    }
}
