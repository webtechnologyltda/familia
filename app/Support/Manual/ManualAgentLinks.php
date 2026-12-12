<?php

namespace App\Support\Manual;

use LaRecipe\Domains\Content\DTOs\DocSet;

class ManualAgentLinks
{
    public static function forPage(DocSet $set, array $payload): array
    {
        if ($set->key !== 'docs') {
            return [];
        }

        $topic = match ($payload['page']['path']) {
            'site' => 'inscricoes',
            'financeiro', 'financeiro-cartoes', 'financeiro-categorias', 'financeiro-lancamentos',
            'financeiro-pagamentos', 'financeiro-relatorios' => 'financeiro',
            'equipe', 'inscricoes', 'painel', 'relatorios', 'tribos' => 'gestao',
            default => null,
        };

        $url = $topic === null
            ? route('larecipe.consultas.root.markdown')
            : route('larecipe.consultas.page', ['path' => $topic.'.md']);
        $prompt = __('larecipe::ui.actions.prompt', ['url' => $url], $payload['locale']['code']);
        $query = rawurlencode($prompt);
        $mcp = route('larecipe.consultas.mcp');

        return ['page' => ['actions' => [
            'prompt' => $prompt,
            'claude' => "https://claude.ai/new?q={$query}",
            'chatgpt' => "https://chatgpt.com/?q={$query}",
            'cursor' => "https://cursor.com/link/prompt?text={$query}",
            'mcp_command' => "claude mcp add --transport http acampamento-familia {$mcp}",
        ]]];
    }
}
