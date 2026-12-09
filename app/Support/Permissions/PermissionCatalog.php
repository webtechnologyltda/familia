<?php

namespace App\Support\Permissions;

use App\Enums\RoleEnum;
use App\Support\Reports\FamilyReportType;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Permission;

final class PermissionCatalog
{
    /** @return array<string, array<string, string>> */
    public static function groups(): array
    {
        $groups = [];
        foreach ([
            'campista' => 'Famílias',
            'tribo' => 'Tribos',
            'equipe::trabalho' => 'Equipe de trabalho',
            'grupo_equipe_trabalho' => 'Grupos da equipe',
            'lancamento' => 'Lançamentos',
            'categoria_lancamento' => 'Categorias financeiras',
            'user' => 'Usuários',
        ] as $resource => $group) {
            foreach (['view_any' => 'Listar', 'view' => 'Abrir ficha', 'create' => 'Cadastrar', 'update' => 'Editar', 'delete' => 'Excluir', 'delete_any' => 'Excluir em lote'] as $action => $label) {
                $groups[$group][$action.'_'.$resource] = $label;
            }
        }
        $groups['Famílias'] += [
            'updateTribo_campista' => 'Alterar a tribo pela lista de famílias',
            'export_campista' => 'Exportar famílias e acessar todos os modelos de relatório',
            'audit_campista' => 'Consultar histórico da inscrição',
            'restoreAudit_campista' => 'Restaurar dados do histórico',
        ];
        $groups['Equipe de trabalho'] += [
            'export_equipe_trabalho' => 'Exportar integrantes',
            'update_equipe_trabalho' => 'Vincular integrante ao grupo da equipe',
        ];
        $groups['Grupos da equipe'] += [
            'restore_grupo_equipe_trabalho' => 'Restaurar',
            'restore_any_grupo_equipe_trabalho' => 'Restaurar em lote',
            'force_delete_grupo_equipe_trabalho' => 'Excluir definitivamente',
            'force_delete_any_grupo_equipe_trabalho' => 'Excluir definitivamente em lote',
            'replicate_grupo_equipe_trabalho' => 'Duplicar',
            'reorder_grupo_equipe_trabalho' => 'Reordenar',
        ];
        $groups['Lançamentos']['export_lancamento'] = 'Exportar lançamentos';
        $groups['Operações da inscrição familiar'] = [
            'invite_waitlisted_family' => 'Gerar convite para família na lista de espera',
            'allocate_family_payment' => 'Receber e ratear pagamento por inscrição',
            'refund_family_registration' => 'Registrar estorno ao cancelar inscrição familiar',
        ];
        $groups['Painel de famílias'] = [
            'widget_family_registration_summary' => 'Visualizar resumo das inscrições familiares',
            'widget_family_checkins' => 'Visualizar gráfico de check-in das famílias',
        ];
        $groups['Recebimentos de cartão'] = [
            'view_any_recebimento_cartao' => 'Listar',
            'view_recebimento_cartao' => 'Consultar recebimento',
            'reconcile_recebimento_cartao' => 'Conciliar recebimentos',
        ];
        $groups['Relatórios']['page_family_reports'] = 'Abrir a central de relatórios das famílias';
        foreach (FamilyReportType::cases() as $report) {
            $groups['Relatórios'][$report->permission()] = $report->label();
        }
        $groups['Saúde'] = ['report_health' => 'Consultar informações de enfermagem'];
        $groups['Auditoria'] = ['view_any_audit' => 'Listar alterações', 'view_audit' => 'Consultar alteração'];
        $groups['Configurações'] = ['page_GeneralSettingsPage' => 'Alterar configurações gerais'];
        $groups['Perfis de acesso'] = ['view_any_role' => 'Listar perfis', 'view_role' => 'Consultar permissões do perfil'];

        return $groups;
    }

    public static function names(): array
    {
        return array_keys(Arr::collapse(static::groups()));
    }

    /** @return list<string> */
    public static function defaultsFor(RoleEnum $role): array
    {
        $groups = static::groups();

        return match ($role) {
            RoleEnum::SuperAdministrador => static::names(),
            RoleEnum::Administrador => [
                ...array_keys(Arr::except(Arr::collapse(Arr::only($groups, ['Famílias', 'Tribos', 'Equipe de trabalho', 'Grupos da equipe', 'Painel de famílias'])), [
                    'audit_campista', 'restoreAudit_campista', 'force_delete_grupo_equipe_trabalho', 'force_delete_any_grupo_equipe_trabalho',
                ])),
                'invite_waitlisted_family',
                'page_family_reports',
                ...array_map(fn (FamilyReportType $report) => $report->permission(), [
                    FamilyReportType::Families, FamilyReportType::Tribes, FamilyReportType::Contacts,
                    FamilyReportType::Pending, FamilyReportType::Capacity, FamilyReportType::Composition,
                    FamilyReportType::Shirts, FamilyReportType::Quality,
                ]),
            ],
            RoleEnum::Financeiro => [
                ...array_keys(Arr::collapse(Arr::only($groups, ['Lançamentos', 'Categorias financeiras', 'Recebimentos de cartão']))),
                'allocate_family_payment',
                'page_family_reports',
                ...array_map(fn (FamilyReportType $report) => $report->permission(), [
                    FamilyReportType::Payments, FamilyReportType::Closure, FamilyReportType::Debts, FamilyReportType::Accountability,
                ]),
            ],
            RoleEnum::Enfermaria => ['view_any_campista', 'view_campista', 'report_health', 'page_family_reports', FamilyReportType::Health->permission()],
            RoleEnum::UsuarioComum => [],
        };
    }

    public static function register(): void
    {
        $known = Permission::where('guard_name', 'web')->pluck('name')->all();
        foreach (array_diff(static::names(), $known) as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }
}
