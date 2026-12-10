<?php

namespace App\Support\Auditing;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\FormaPagamento;
use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\LiberacaoInscricoesStatusEnum;
use App\Enums\RootRegistrationRedirectEnum;
use App\Enums\StatusInscricao;
use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\EquipeTrabalho;
use App\Models\GrupoEquipeTrabalho;
use App\Models\Lancamento;
use App\Models\Tribo;
use App\Models\User;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\IconCatalog;
use App\Support\Permissions\PermissionCatalog;
use App\Support\Security\SensitiveDataRedactor;
use Illuminate\Support\Carbon;

final class AuditValuePresenter
{
    public static function comparison(array $oldValues, array $newValues, ?string $type = null): array
    {
        $redactor = app(SensitiveDataRedactor::class);
        $type = class_basename($type ?? '');
        $before = self::fields($redactor->redact($oldValues));
        $after = self::fields($redactor->redact($newValues));
        $rows = [];
        foreach (array_keys($before + $after) as $path) {
            $old = $before[$path] ?? null;
            $new = $after[$path] ?? null;
            if ($old === $new) {
                continue;
            }
            $entry = $new ?? $old;
            if ($entry['key'] === 'permissions' && $old && $new) {
                $oldNames = self::permissionNames($old['value']);
                $newNames = self::permissionNames($new['value']);
                $removed = array_diff($oldNames, $newNames);
                $added = array_diff($newNames, $oldNames);
                if (! $removed && ! $added) {
                    continue;
                }
                $old['value'] = $removed;
                $new['value'] = $added;
            }
            $rows[] = [
                'group' => $entry['group'],
                'key' => $entry['key'],
                'label' => match ([$type, $entry['key']]) {
                    ['Lancamento', 'nome'] => 'Descrição do lançamento',
                    ['Lancamento', 'descricao'] => 'Observação',
                    default => AuditPresenter::label('fields', $entry['key']),
                },
                'before' => self::display($old, $type),
                'after' => self::display($new, $type),
            ];
        }

        return $rows;
    }

    private static function fields(array $values, string $group = '', array $path = []): array
    {
        $entries = [];
        foreach ($values as $key => $value) {
            $key = (string) $key;
            $current = [...$path, $key];
            if ($key === 'familiares' && is_array($value)) {
                $occurrences = [];
                foreach (array_values($value) as $index => $member) {
                    if (! is_array($member)) {
                        continue;
                    }
                    $name = (string) ($member['nome'] ?? '');
                    $occurrences[$name] = ($occurrences[$name] ?? 0) + 1;
                    $memberGroup = 'Integrante · '.($name ?: (string) ($index + 1));
                    if ($occurrences[$name] > 1) {
                        $memberGroup .= ' ('.$occurrences[$name].')';
                    }
                    $entries += self::fields($member, $memberGroup, [...$current, $name, $occurrences[$name]]);
                }
            } elseif (is_array($value) && ! in_array($key, ['permissions', 'roles', 'avatar_url', 'image_path'], true)) {
                $entries += self::fields($value, AuditPresenter::label('fields', $key), $current);
            } else {
                $entries[serialize($current)] = ['key' => $key, 'value' => $value, 'group' => $group,
                    'parish' => $key === 'comunidade' ? ($values['paroquia'] ?? null) : null,
                    'registrationType' => $key === 'registration_id' ? ($values['registration_type'] ?? null) : null];
            }
        }

        return $entries;
    }

    private static function permissionNames(mixed $value): array
    {
        return collect((array) $value)
            ->map(fn ($item) => is_array($item) ? ($item['name'] ?? null) : $item)
            ->filter(fn ($name) => is_string($name) || is_int($name))
            ->values()->all();
    }

    private static function display(?array $entry, string $type): string
    {
        $value = $entry['value'] ?? null;
        if ($value === null || $value === '' || $value === []) {
            return 'Não informado';
        }
        $key = $entry['key'];
        if ($value === '[REDACTED]') {
            return 'Dado protegido';
        }
        if ($key === 'permissions') {
            $labels = [];
            foreach (PermissionCatalog::groups() as $area => $options) {
                foreach ($options as $name => $label) {
                    $labels[$name] = $area.' · '.$label;
                }
            }

            return collect(self::permissionNames($value))->map(fn ($name) => $labels[$name] ?? 'Permissão anterior')->implode("\n");
        }
        if (in_array($key, ['avatar_url', 'image_path'], true)) {
            return 'Imagem cadastrada';
        }
        if ($key === 'roles' && is_array($value)) {
            return collect($value)->map(fn ($item) => is_array($item) ? ($item['name'] ?? 'Perfil anterior') : $item)->implode(', ');
        }
        if (is_string($value) && strlen($value) > 120_000) {
            return 'Conteúdo extenso demais para visualização.';
        }
        if (! is_scalar($value)) {
            return 'Valor indisponível';
        }
        $enum = match ($key) {
            'status' => match ($type) {
                'Campista' => StatusInscricao::class, 'EquipeTrabalho' => StatusInscricaoEquipeTrabalho::class,
                'Lancamento' => StatusLacamento::class, 'RecebimentoCartao' => CardReceiptStatus::class, default => null,
            },
            'tipo' => TipoLacamento::class, 'forma_pagamento' => FormaPagamento::class,
            'liberacao_inscricoes_status' => LiberacaoInscricoesStatusEnum::class,
            'liberacao_inscricoes_equipe_trabalho_status' => LiberacaoInscricoesEquipeTrabalhoStatusEnum::class,
            'redirecionamento_pagina_inicial_inscricoes' => RootRegistrationRedirectEnum::class,
            'cartao_regra_recebimento', 'regra_recebimento_cartao' => CardReceiptRule::class, 'cartao_contagem_dias', 'contagem_dias_cartao' => CardDayCountingMode::class,
            'cartao_modo_conciliacao', 'modo_conciliacao', 'modo_conciliacao_cartao' => CardReconciliationMode::class, default => null,
        };
        if ($enum) {
            foreach ($enum::cases() as $case) {
                if ((string) $case->value === (string) $value || $case->name === $value) {
                    return $case->getLabel();
                }
            }

            return 'Opção anterior ('.$value.')';
        }

        $relation = match ($key) {
            'registration_id' => match (class_basename($entry['registrationType'] ?? '')) {
                'Campista' => [Campista::class, 'nome'],
                'EquipeTrabalho' => [EquipeTrabalho::class, 'nome'],
                default => null,
            },
            'tribo_id' => [Tribo::class, 'cor'], 'grupo_equipe_trabalho_id' => [GrupoEquipeTrabalho::class, 'nome'],
            'categoria_lancamento_id' => [CategoriaLancamento::class, 'nome'],
            'lancamento_id', 'estorno_de', 'cobranca_de' => [Lancamento::class, 'nome'],
            'user_id', 'impersonated_user_id', 'impersonator_user_id', 'cartao_revisado_por', 'conciliado_por' => [User::class, 'name'],
            default => null,
        };
        if ($relation && is_numeric($value)) {
            [$model, $attribute] = $relation;

            return $model::whereKey($value)->value($attribute) ?? 'Registro nº '.$value.' (indisponível)';
        }
        if (is_bool($value) || in_array($key, ['ativo', 'presenca', 'is_equipe_externa', 'ja_participou_retiro', 'aceite_termo_inscricao', 'aceitar_politica_privacidade', 'cartao_revisao_pendente'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null ? 'Não informado' : (filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Sim' : 'Não');
        }
        if (in_array($key, ['valor', 'valor_padrao', 'valor_acampamento', 'valor_acampamento_infantil', 'valor_equipe_interna', 'valor_equipe_externa'], true) && is_numeric($value)) {
            return 'R$ '.number_format($value / 100, 2, ',', '.');
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ].*)?$/D', $value)) {
            try {
                return Carbon::parse($value)->timezone(config('app.timezone'))->format(strlen($value) === 10 ? 'd/m/Y' : 'd/m/Y H:i');
            } catch (\Exception) {
                return 'Data inválida';
            }
        }

        return match ($key) {
            'registration_type' => AuditPresenter::entityLabel($value),
            'icone' => IconCatalog::label((string) $value),
            'liberacao_inscricoes_bloco' => trim(strip_tags((string) $value)),
            'guard_name' => $value === 'web' ? 'Painel' : (string) $value,
            'paroquia' => is_numeric($value) ? ParishCommunityLabels::parishLabel($value) : (string) $value,
            'comunidade' => ParishCommunityLabels::communityLabel($entry['parish'], $value),
            'parentesco' => \App\Support\Campistas\FamilyMemberRole::label((string) $value),
            'tamanho_camiseta' => $value === 'O' ? 'Outro tamanho' : (string) $value,
            'system_key' => ['inscricao' => 'Inscrição', 'contribuicao_equipe_trabalho' => 'Contribuição da equipe de trabalho'][$value] ?? 'Categoria do sistema',
            default => (string) $value,
        };
    }
}
