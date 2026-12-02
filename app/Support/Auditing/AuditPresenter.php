<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class AuditPresenter
{
    /** @var array<string, string> */
    private const array EVENT_LABELS = [
        'created' => 'Criado',
        'updated' => 'Atualizado',
        'deleted' => 'Excluído',
        'restored' => 'Restaurado',
        'login' => 'Login',
        'logout' => 'Logout',
        'permissions_updated' => 'Permissões atualizadas',
        'impersonation_started' => 'Impersonação iniciada',
        'impersonation_ended' => 'Impersonação encerrada',
    ];

    /** @var array<string, string> */
    private const array ENTITY_LABELS = [
        'Audit' => 'Auditoria',
        'Campista' => 'Inscrição de campista',
        'CategoriaLancamento' => 'Categoria de lançamento',
        'EquipeTrabalho' => 'Inscrição de equipe de trabalho',
        'GrupoEquipeTrabalho' => 'Grupo de equipe de trabalho',
        'Lancamento' => 'Lançamento',
        'LancamentoItem' => 'Item de lançamento',
        'Role' => 'Papel de acesso',
        'Tribo' => 'Tribo',
        'User' => 'Usuário',
        'WaitlistEntry' => 'Fila de espera',
    ];

    public static function eventLabel(mixed $event): string
    {
        $event = is_scalar($event) ? (string) $event : '';

        return self::EVENT_LABELS[$event] ?? Str::of($event)->replace('_', ' ')->headline()->toString();
    }

    public static function eventColor(mixed $event): string
    {
        return match (is_scalar($event) ? (string) $event : '') {
            'created', 'login', 'restored' => 'success',
            'updated', 'permissions_updated' => 'warning',
            'deleted' => 'danger',
            'impersonation_started', 'impersonation_ended' => 'info',
            default => 'gray',
        };
    }

    public static function entityLabel(mixed $type): string
    {
        if (! is_string($type) || $type === '') {
            return 'Sistema';
        }

        $basename = class_basename($type);

        return self::ENTITY_LABELS[$basename] ?? Str::headline($basename);
    }

    public static function actorName(Audit $audit): string
    {
        return self::modelDisplayName($audit->getRelationValue('user')) ?? 'Sistema';
    }

    public static function actorEmail(Audit $audit): ?string
    {
        $user = $audit->getRelationValue('user');

        if (! $user instanceof Model) {
            return null;
        }

        $email = $user->getAttribute('email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    public static function impersonatorName(Audit $audit): ?string
    {
        return self::modelDisplayName($audit->getRelationValue('impersonator'));
    }

    /** @return array<int, string> */
    public static function tags(Audit $audit): array
    {
        $tags = $audit->getAttribute('tags');

        if (! is_string($tags) || $tags === '') {
            return [];
        }

        return collect(explode(',', $tags))
            ->map(fn (string $tag): string => trim($tag))
            ->filter()
            ->values()
            ->all();
    }

    private static function modelDisplayName(mixed $model): ?string
    {
        if (! $model instanceof Model) {
            return null;
        }

        foreach (['name', 'email'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
