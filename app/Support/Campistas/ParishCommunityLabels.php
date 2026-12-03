<?php

namespace App\Support\Campistas;

final class ParishCommunityLabels
{
    private const array PARISHES = [
        0 => [
            'full' => 'Paróquia São Domingos e Nossa Senhora do Carmo',
            'short' => 'São Domingos e N. Sra. do Carmo',
        ],
        1 => [
            'full' => 'Paróquia Santa Luzia',
            'short' => 'Santa Luzia',
        ],
        2 => [
            'full' => 'Outra paróquia',
            'short' => 'Outra paróquia',
        ],
    ];

    private const array COMMUNITIES = [
        0 => [
            ['full' => 'Comunidade Matriz de São Domingos e Nossa Senhora do Carmo', 'short' => 'Matriz São Domingos e N. Sra. do Carmo'],
            ['full' => 'Comunidade Nossa Senhora das Graças', 'short' => 'Nossa Senhora das Graças'],
            ['full' => 'Comunidade São Paulo', 'short' => 'São Paulo'],
            ['full' => 'Comunidade Nossa Senhora do Rosário', 'short' => 'Nossa Senhora do Rosário'],
            ['full' => 'Comunidade Imaculado Coração de Maria', 'short' => 'Imaculado Coração de Maria'],
        ],
        1 => [
            ['full' => 'Comunidade Santa Luzia - Machados', 'short' => 'Santa Luzia - Machados'],
            ['full' => 'Comunidade Santa Teresinha', 'short' => 'Santa Teresinha'],
            ['full' => 'Comunidade São Francisco', 'short' => 'São Francisco'],
            ['full' => 'Comunidade Sagrado Coração', 'short' => 'Sagrado Coração'],
            ['full' => 'Comunidade Nossa Senhora de Fátima', 'short' => 'Nossa Senhora de Fátima'],
            ['full' => 'Comunidade Santo Agostinho', 'short' => 'Santo Agostinho'],
            ['full' => 'Comunidade São José', 'short' => 'São José'],
            ['full' => 'Comunidade Nossa Senhora Aparecida', 'short' => 'Nossa Senhora Aparecida'],
        ],
    ];

    public static function parishLabel(mixed $parish, bool $short = false): ?string
    {
        if ($parish === null || $parish === '') {
            return null;
        }

        $labelType = $short ? 'short' : 'full';

        return self::PARISHES[(int) $parish][$labelType] ?? (string) $parish;
    }

    /** @return array<int, string> */
    public static function parishOptions(bool $short = false): array
    {
        $labelType = $short ? 'short' : 'full';

        return collect(self::PARISHES)
            ->map(fn (array $labels): string => $labels[$labelType])
            ->all();
    }

    public static function communityLabel(mixed $parish, mixed $community, bool $short = false): ?string
    {
        if ($community === null || $community === '') {
            return null;
        }

        if (! is_numeric($community)) {
            return trim((string) $community);
        }

        $labelType = $short ? 'short' : 'full';

        return self::COMMUNITIES[(int) $parish][(int) $community][$labelType] ?? (string) $community;
    }

    /** @return array<int, string> */
    public static function communityOptions(mixed $parish, bool $short = false): array
    {
        if ($parish === null || $parish === '' || ! is_numeric($parish)) {
            return [];
        }

        $labelType = $short ? 'short' : 'full';

        return collect(self::COMMUNITIES[(int) $parish] ?? [])
            ->map(fn (array $labels): string => $labels[$labelType])
            ->all();
    }

    public static function familyParticipation(array $data): array
    {
        if (array_key_exists('paroquia', $data)) {
            return $data;
        }

        $affiliations = collect($data['familiares'] ?? [])
            ->filter(fn ($member) => is_array($member) && filled($member['paroquia'] ?? null))
            ->map(fn (array $member) => array_intersect_key($member, array_flip(['paroquia', 'comunidade', 'outra_comunidade'])))
            ->unique(fn (array $member) => self::familyLabel($member));

        if ($affiliations->count() === 1) {
            return $data + $affiliations->first();
        }

        if ($affiliations->count() > 1) {
            $data['participacoes_anteriores'] = $affiliations->map(fn ($member) => self::familyLabel($member))->values()->all();
        }

        return $data;
    }

    public static function familyLabel(array $data, bool $short = false): string
    {
        $parish = $data['paroquia'] ?? null;
        $name = is_numeric($parish) ? self::parishLabel($parish, $short) : $parish;
        $community = (string) $parish === '2'
            ? ($data['outra_comunidade'] ?? null)
            : self::communityLabel($parish, $data['comunidade'] ?? null, $short);

        return collect([$name, $community])->filter(fn ($part) => filled($part))->implode(' · ') ?: 'Não informada';
    }

    public static function combinedLabel(mixed $parish, mixed $community, bool $short = false, string $emptyLabel = 'Sem comunidade'): string
    {
        $parishLabel = self::parishLabel($parish, $short);
        $communityLabel = self::communityLabel($parish, $community, $short);

        if ($parishLabel === null || $communityLabel === null) {
            return $emptyLabel;
        }

        return $parishLabel.' / '.$communityLabel;
    }
}
