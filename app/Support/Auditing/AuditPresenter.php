<?php

namespace App\Support\Auditing;

use App\Models\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class AuditPresenter
{
    public static function label(string $group, string $key): string
    {
        $labels = trans('audit.'.$group);

        return $labels[$key] ?? Str::headline($key);
    }

    public static function subjectName(Model $subject): ?string
    {
        $name = match (class_basename($subject)) {
            'SettingsProperty' => 'Configurações gerais',
            'RecebimentoCartao' => 'Repasse nº '.$subject->numero_repasse.' do lançamento nº '.$subject->lancamento_id,
            'Tribo' => $subject->cor,
            'Role', 'User' => $subject->name,
            default => $subject->getAttribute('nome'),
        };

        return filled($name) ? mb_substr((string) $name, 0, 255) : null;
    }

    public static function reference(Audit $audit): string
    {
        if (filled($audit->record_label)) {
            return $audit->record_label.' · nº '.$audit->auditable_id;
        }
        foreach (['nome', 'name', 'cor'] as $field) {
            $name = $audit->getAttribute('reference_'.$field) ?? $audit->getAttribute('previous_'.$field) ?? $audit->new_values[$field] ?? $audit->old_values[$field] ?? null;
            if (is_string($name) && trim($name) !== '') {
                return $name.' · nº '.$audit->auditable_id;
            }
        }

        return 'Registro nº '.$audit->auditable_id;
    }

    public static function eventLabel(mixed $event): string
    {
        $event = is_scalar($event) ? (string) $event : '';

        return self::label('events', $event);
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

        return self::label('entities', $basename);
    }

    public static function actorName(Audit $audit): string
    {
        return self::modelDisplayName($audit->getRelationValue('user')) ?? ($audit->user_id ? 'Usuário indisponível' : 'Sem usuário identificado');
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
