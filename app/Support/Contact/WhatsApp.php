<?php

namespace App\Support\Contact;

final class WhatsApp
{
    public static function url(mixed $phone): ?string
    {
        if (! is_string($phone) && ! is_int($phone)) {
            return null;
        }

        $phone = trim((string) $phone);
        if (! preg_match('/\A\+?[\d\h().-]+\z/u', $phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '00')) {
            $digits = substr($digits, 2);
        } elseif (! str_starts_with($phone, '+')) {
            if (preg_match('/\A[1-9]\d{9,10}\z/', $digits)) {
                $digits = '55'.$digits;
            } elseif (! str_starts_with($digits, '55')) {
                return null;
            }
        }

        if (! preg_match('/\A[1-9]\d{7,14}\z/', $digits)
            || (str_starts_with($digits, '55') && ! preg_match('/\A55[1-9]\d{9,10}\z/', $digits))) {
            return null;
        }

        return 'https://wa.me/'.$digits;
    }

    /** @return list<string> */
    public static function registrationPhones(array $data): array
    {
        $contacts = [];
        foreach ([
            ['telefone_contato', 'telefone_campista'],
            ['telefone_contato1', 'telefone_responsavel', 'telefone_reponsavel'],
            ['telefone_contato2'],
        ] as $keys) {
            foreach ($keys as $key) {
                $phone = $data[$key] ?? null;
                if ((! is_string($phone) && ! is_int($phone)) || blank($phone)) {
                    continue;
                }

                $phone = trim((string) $phone);
                $contacts[self::url($phone) ?? $phone] ??= $phone;

                break;
            }
        }

        return array_values($contacts);
    }
}
