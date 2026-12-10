<?php

use App\Models\User;
use App\Support\Manual\PanelManual;
use Illuminate\Support\Facades\Route;
use LaRecipe\Domains\Delivery\Services\RequestResolver;

it('requires panel access for the manual, its article formats and its images', function () {
    $htmlPaths = [
        '/admin/ajuda',
        '/admin/ajuda.md',
        '/admin/ajuda/financeiro-lancamentos',
        '/admin/ajuda/financeiro-lancamentos.md',
        '/admin/ajuda/_assets/current/financeiro-criar.webp',
    ];
    $article = '/admin/ajuda/financeiro-lancamentos';
    $json = ['Accept' => RequestResolver::JSON_TYPE];

    foreach ($htmlPaths as $path) {
        $this->get($path)->assertRedirect(route('filament.admin.auth.login'));
    }
    $this->get($article, $json)->assertUnauthorized();

    $this->actingAs(User::factory()->create());

    foreach ($htmlPaths as $path) {
        $this->get($path)->assertForbidden();
    }
    $this->get($article, $json)->assertForbidden();
});

it('honors the panel second factor before showing the manual', function () {
    $user = User::factory()->create()->assignRole('Financeiro');
    $user->breezySessions()->create([
        'two_factor_secret' => 'TESTSECRET',
        'two_factor_confirmed_at' => now(),
    ]);
    $article = '/admin/ajuda/financeiro-lancamentos';

    $this->actingAs($user)->get($article)->assertRedirect(route('filament.admin.auth.two-factor', ['next' => $article]));

    $user->setTwoFactorSession();

    $this->get($article)->assertOk();
});

it('renders the illustrated article in Portuguese and keeps the documentation private', function () {
    $this->actingAs(User::factory()->create()->assignRole('Financeiro'));

    $this->get('/admin/ajuda')->assertOk()->assertSee('Buscar no manual');
    $this->get('/admin/ajuda/financeiro-lancamentos.md')->assertOk()->assertSee('Cadastrar um lançamento');

    $image = $this->get('/admin/ajuda/_assets/current/financeiro-criar.webp')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');

    expect($image->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($image->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and(Route::has('larecipe.docs.mcp'))->toBeFalse();

    $this->get('/admin/ajuda/mcp')->assertNotFound();
});

it('loads the matching sections for the panel help shortcuts', function () {
    $this->actingAs(User::factory()->create()->assignRole('Financeiro'));

    $this->get('/admin/lancamentos/create')
        ->assertOk()
        ->assertSee('Ajuda desta tela')
        ->assertSee('/admin/ajuda/financeiro-lancamentos#cadastrar-um-lancamento');

    expect(PanelManual::url())->toBe('/admin/ajuda');

    $articles = [];
    $panelRoutes = collect(Route::getRoutes()->getRoutesByName())
        ->keys()
        ->filter(fn (string $name): bool => str_starts_with($name, 'filament.admin.pages.') || str_starts_with($name, 'filament.admin.resources.'));

    foreach ($panelRoutes as $name) {
        [$path, $heading] = array_pad(explode('#', PanelManual::url($name), 2), 2, null);

        expect($path)->not->toBe('/admin/ajuda');

        $articles[$path] ??= $this->get($path, ['Accept' => RequestResolver::JSON_TYPE])
            ->assertOk()
            ->json('page.html');

        if ($heading !== null) {
            expect($articles[$path])->toContain('id="'.$heading.'"');
        }
    }
});
