<?php

namespace App\Support;

use Illuminate\Support\Facades\Cookie;

class RegistrationConfirmation
{
    private static function key(string $type): string
    {
        return 'registration_'.$type.'_'.bin2hex(config('acampamento.edicao'));
    }

    public static function remember(string $type, bool $waiting): void
    {
        $key = self::key($type);
        session()->put($key, $waiting);
        Cookie::queue($key, $waiting ? 'waiting' : 'received', 90 * 24 * 60);
    }

    public static function waiting(string $type): ?bool
    {
        $key = self::key($type);

        return session()->get($key) ?? session()->get('registration_confirmation.'.$type) ?? match (request()->cookie($key)) {
            'received' => false,
            'waiting' => true,
            default => null,
        };
    }

    public static function forget(string $type): void
    {
        $key = self::key($type);
        session()->forget([$key, 'registration_confirmation.'.$type]);
        Cookie::expire($key);
    }
}
