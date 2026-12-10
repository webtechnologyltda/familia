<?php

namespace App\Support\Manual;

use Illuminate\Support\Str;

class PanelManual
{
    public static function url(?string $panelRoute = null): string
    {
        [$page, $heading] = match (Str::after($panelRoute ?? '', 'filament.admin.')) {
            'pages.dashboard' => ['painel', null],
            'pages.financial-dashboard' => ['financeiro', null],
            'pages.family-reports' => ['relatorios', null],
            'pages.general-settings-page' => ['configuracoes', null],
            'pages.meu-perfil' => ['painel', 'cuidar-da-sua-conta'],

            'resources.lancamentos.index' => ['financeiro-lancamentos', 'localizar-um-lancamento'],
            'resources.lancamentos.create' => ['financeiro-lancamentos', 'cadastrar-um-lancamento'],
            'resources.lancamentos.batch' => ['financeiro-lancamentos', 'registrar-lancamentos-em-lote'],
            'resources.lancamentos.view' => ['financeiro-lancamentos', 'consultar-os-detalhes'],
            'resources.lancamentos.edit' => ['financeiro-lancamentos', 'editar-um-lancamento'],
            'resources.categoria-lancamentos.index' => ['financeiro-categorias', 'encontrar-uma-categoria'],
            'resources.categoria-lancamentos.create' => ['financeiro-categorias', 'cadastrar-uma-categoria'],
            'resources.categoria-lancamentos.edit' => ['financeiro-categorias', 'editar-uma-categoria'],
            'resources.recebimentos-cartao.index' => ['financeiro-cartoes', 'acompanhar-os-repasses'],
            'resources.recebimentos-cartao.view' => ['financeiro-cartoes', 'ver-os-detalhes-do-repasse'],

            'resources.campistas.index' => ['inscricoes', null],
            'resources.campistas.create' => ['inscricoes', 'cadastrar-uma-familia'],
            'resources.campistas.view' => ['inscricoes', 'abrir-a-ficha-da-familia'],
            'resources.campistas.edit' => ['inscricoes', 'editar-uma-inscricao'],
            'resources.equipe-trabalhos.index' => ['equipe', null],
            'resources.equipe-trabalhos.create' => ['equipe', 'cadastrar-uma-inscricao-de-equipe'],
            'resources.equipe-trabalhos.view' => ['equipe', 'abrir-a-ficha-de-equipe'],
            'resources.equipe-trabalhos.edit' => ['equipe', 'editar-uma-inscricao-de-equipe'],
            'resources.grupo-equipe-trabalhos.index' => ['equipe', 'organizar-os-grupos-da-equipe'],
            'resources.grupo-equipe-trabalhos.create' => ['equipe', 'cadastrar-um-grupo-da-equipe'],
            'resources.grupo-equipe-trabalhos.edit' => ['equipe', 'editar-um-grupo-da-equipe'],
            'resources.tribos.index' => ['tribos', null],
            'resources.tribos.create' => ['tribos', 'cadastrar-uma-tribo'],
            'resources.tribos.edit' => ['tribos', 'editar-uma-tribo'],
            'resources.users.index' => ['acesso', 'gerenciar-usuarios'],
            'resources.users.create' => ['acesso', 'cadastrar-um-usuario'],
            'resources.users.edit' => ['acesso', 'editar-um-usuario'],
            'resources.roles.index' => ['acesso', 'gerenciar-perfis-de-acesso'],
            'resources.roles.create' => ['acesso', 'cadastrar-um-perfil-de-acesso'],
            'resources.roles.view' => ['acesso', 'consultar-um-perfil-de-acesso'],
            'resources.roles.edit' => ['acesso', 'editar-um-perfil-de-acesso'],
            'resources.audits.index' => ['auditoria', null],
            'resources.audits.view' => ['auditoria', 'ler-os-detalhes-da-auditoria'],
            'resources.exceptions.index' => ['erros', null],
            'resources.exceptions.view' => ['erros', 'consultar-um-erro'],
            default => [null, null],
        };

        $url = route('larecipe.docs.page', ['path' => $page], absolute: false);

        return $heading === null ? $url : $url.'#'.$heading;
    }
}
