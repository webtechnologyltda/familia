<?php

namespace App\Support\Auditing;

use Illuminate\Support\Str;

final class AuditValuePresenter
{
    private const int MAX_RENDERABLE_BYTES = 120_000;

    /** @var array<string, string> */
    private const array FIELD_LABELS = [
        'auditable_id' => 'ID da entidade',
        'created_at' => 'Criado em',
        'email' => 'E-mail',
        'form_data' => 'Dados do formulário',
        'impersonated_user_id' => 'Usuário impersonado',
        'impersonator_user_id' => 'Responsável pela impersonação',
        'name' => 'Nome',
        'nome' => 'Nome',
        'password' => 'Senha',
        'permissions' => 'Permissões',
        'remember_token' => 'Token de sessão',
        'roles' => 'Papéis de acesso',
        'status' => 'Status',
        'updated_at' => 'Atualizado em',
    ];

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     * @return array<int, array{field: string, label: string, before: array{display: string, kind: string}, after: array{display: string, kind: string}, changed: bool}>
     */
    public static function comparison(array $oldValues, array $newValues): array
    {
        $fields = array_values(array_unique([...array_keys($oldValues), ...array_keys($newValues)]));

        return array_map(static function (string|int $field) use ($oldValues, $newValues): array {
            $field = (string) $field;
            $before = $oldValues[$field] ?? null;
            $after = $newValues[$field] ?? null;

            return [
                'field' => $field,
                'label' => self::FIELD_LABELS[$field] ?? Str::of($field)->replace('_', ' ')->headline()->toString(),
                'before' => self::present($before),
                'after' => self::present($after),
                'changed' => self::fingerprint($before) !== self::fingerprint($after),
            ];
        }, $fields);
    }

    /** @return array{display: string, kind: string} */
    private static function present(mixed $value): array
    {
        if ($value === null) {
            return ['display' => 'Não informado', 'kind' => 'empty'];
        }

        if (is_bool($value)) {
            return ['display' => $value ? 'Sim' : 'Não', 'kind' => 'boolean'];
        }

        if (is_array($value) || is_object($value)) {
            $encoded = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (! is_string($encoded)) {
                return ['display' => 'Valor indisponível', 'kind' => 'empty'];
            }

            if (strlen($encoded) > self::MAX_RENDERABLE_BYTES) {
                return [
                    'display' => 'Valor muito grande para exibição direta na auditoria.',
                    'kind' => 'oversized',
                ];
            }

            return ['display' => $encoded, 'kind' => 'json'];
        }

        $display = is_scalar($value) ? (string) $value : 'Valor indisponível';

        if (strlen($display) > self::MAX_RENDERABLE_BYTES) {
            return [
                'display' => 'Valor muito grande para exibição direta na auditoria.',
                'kind' => 'oversized',
            ];
        }

        return [
            'display' => $display,
            'kind' => $display === '[REDACTED]' ? 'redacted' : 'text',
        ];
    }

    private static function fingerprint(mixed $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : serialize($value);
    }
}
