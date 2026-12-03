<?php

namespace App\Support\Permissions;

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
        $groups['Recebimentos de cartão'] = [
            'view_any_recebimento_cartao' => 'Listar',
            'view_recebimento_cartao' => 'Consultar recebimento',
            'reconcile_recebimento_cartao' => 'Conciliar recebimentos',
        ];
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

    public static function register(): void
    {
        $known = Permission::where('guard_name', 'web')->pluck('name')->all();
        foreach (array_diff(static::names(), $known) as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }
}
