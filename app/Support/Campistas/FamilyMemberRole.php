<?php

namespace App\Support\Campistas;

final class FamilyMemberRole
{
    public const REGISTRANT = 'Responsável pela inscrição';

    public const LABELS = [
        self::REGISTRANT => self::REGISTRANT,
        'Conjuge' => 'Cônjuge ou companheiro(a)',
        'Pai' => 'Pai',
        'Mãe' => 'Mãe',
        'Filhos' => 'Filho(a)',
        'Irmao' => 'Irmão ou irmã',
        'Avos' => 'Avô ou avó',
        'Neto' => 'Neto(a)',
        'Outro' => 'Outro vínculo',
    ];

    public static function label(?string $role): ?string
    {
        return $role === 'Mae' ? 'Mãe' : (self::LABELS[$role] ?? $role);
    }
}
