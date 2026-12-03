<?php

namespace App\Support\Financeiro;

class BRL
{
    public static function format(int $cents): string
    {
        $digits = str_pad(ltrim((string) $cents, '-'), 3, '0', STR_PAD_LEFT);
        $reais = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', substr($digits, 0, -2));

        return ($cents < 0 ? '-' : '').$reais.','.substr($digits, -2);
    }

    public static function parse(mixed $value): ?int
    {
        if (! is_string($value) || ! preg_match('/\A(?:0|[1-9]\d*|[1-9]\d{0,2}(?:\.\d{3})+),\d{2}\z/', $value)) {
            return null;
        }

        $digits = ltrim(str_replace(['.', ','], '', $value), '0');
        $cents = (int) $digits;

        return (string) $cents === ($digits === '' ? '0' : $digits) ? $cents : null;
    }
}
