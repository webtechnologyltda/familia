<?php

namespace App\Support\Campistas;

final class MemberHealth
{
    /**
     * A missing answer in an older registration is distinct from an explicit "no".
     */
    public static function details(array $member): ?array
    {
        $medication = self::note($member, 'toma_remedio', 'remedio');
        $recommendation = self::note($member, 'tem_recomendacao', 'recomendacao');
        if ($medication === null && $recommendation === null) {
            return null;
        }

        $note = self::note($member, 'medicamento_controlado', 'medicamento_controlado_observacao');
        $controlled = match (true) {
            $medication === null => 'Não se aplica',
            $note !== null => 'Sim · '.$note,
            in_array($member['medicamento_controlado'] ?? null, [0, '0', false], true) => 'Não',
            default => 'Não informado',
        };

        return ['medication' => $medication, 'controlled' => $controlled, 'recommendation' => $recommendation];
    }

    private static function note(array $member, string $question, string $observation): ?string
    {
        $answer = $member[$question] ?? null;
        if (in_array($answer, [false, 0, '0'], true)) {
            return null;
        }

        $text = trim((string) ($member[$observation] ?? ''));

        return $text !== '' ? $text : (in_array($answer, [true, 1, '1'], true) ? 'Sem detalhes' : null);
    }
}
