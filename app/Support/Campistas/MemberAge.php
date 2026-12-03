<?php

namespace App\Support\Campistas;

use DateTimeImmutable;

class MemberAge
{
    public static function years(array $member): ?int
    {
        $date = $member['data_nascimento'] ?? null;

        if (blank($date)) {
            $legacy = filter_var($member['Idade'] ?? $member['idade'] ?? null, FILTER_VALIDATE_INT);

            return $legacy !== false && $legacy >= 0 && $legacy <= 120 ? $legacy : null;
        }

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return null;
        }

        $today = today();
        $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $today->getTimezone());

        if (! $birth || $birth->format('Y-m-d') !== $date || $birth > $today) {
            return null;
        }

        return $birth->diff($today)->y;
    }
}
