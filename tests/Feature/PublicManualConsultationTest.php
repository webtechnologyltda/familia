<?php

use App\Models\User;
use LaRecipe\Domains\Delivery\Services\RequestResolver;

it('serves the public reference and search to readers without a panel session', function () {
    $this->get('/ajuda-ia')->assertOk()->assertSeeText('Abrir no ChatGPT');
    $this->get('/ajuda-ia/llms.txt')->assertOk()->assertSee('/ajuda-ia/financeiro.md');

    $this->get('/ajuda-ia/financeiro.md')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertDontSee('/admin/ajuda');

    $results = $this->getJson('/ajuda-ia/ask?'.http_build_query(['q' => 'pagamento parcial']))
        ->assertOk()
        ->json('results');

    expect(array_column($results, 'markdown_url'))->toContain(route('larecipe.consultas.page', ['path' => 'financeiro.md']));

    $this->get('/ajuda-ia/auditoria.md')->assertNotFound();
    $this->get('/ajuda-ia/_assets/current/financeiro-criar.webp')->assertNotFound();
    $this->get('/admin/ajuda/financeiro-lancamentos.md')->assertRedirect(route('filament.admin.auth.login'));
});

it('allows anonymous MCP clients to read only the public reference', function () {
    $headers = ['Accept' => 'application/json, text/event-stream'];
    $list = $this->postJson('/ajuda-ia/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ], $headers)->assertOk()->json('result.tools');

    expect(collect($list)->pluck('name')->sort()->values()->all())
        ->toBe(['list_pages', 'read_page', 'search_docs']);

    $this->postJson('/ajuda-ia/mcp', [
        'jsonrpc' => '2.0',
        'id' => 2,
        'method' => 'tools/call',
        'params' => ['name' => 'read_page', 'arguments' => ['path' => 'financeiro']],
    ], $headers)
        ->assertOk()
        ->assertJsonPath('result.isError', false)
        ->assertJsonPath('result._meta.markdown_url', route('larecipe.consultas.page', ['path' => 'financeiro.md']));

    $this->postJson('/ajuda-ia/mcp', [
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => 'read_page', 'arguments' => ['path' => 'auditoria', 'set' => 'docs']],
    ], $headers)
        ->assertOk()
        ->assertJsonPath('result.isError', true);
});

it('sends external assistants to the corresponding public article from the private reader', function () {
    $response = $this->actingAs(User::factory()->create()->assignRole('Financeiro'))
        ->get('/admin/ajuda/financeiro-pagamentos', ['Accept' => RequestResolver::JSON_TYPE])
        ->assertOk();

    $page = $response->json('page');
    $publicMarkdown = route('larecipe.consultas.page', ['path' => 'financeiro.md']);

    expect($page['markdown_url'])->toEndWith('/admin/ajuda/financeiro-pagamentos.md')
        ->and($page['actions']['chatgpt'])->toContain(rawurlencode($publicMarkdown))
        ->and($page['actions']['claude'])->toContain(rawurlencode($publicMarkdown))
        ->and($page['actions']['mcp_command'])->toContain(route('larecipe.consultas.mcp'));
});
