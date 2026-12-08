<?php

use App\Settings\GeneralSettings;

it('uses a single public canonical for the family registration pages', function () {
    $this->app->instance('env', 'production');
    config(['app.url' => 'https://camp.example']);

    foreach (['welcome', 'campista'] as $routeName) {
        $this->get(route($routeName, absolute: false).'?utm_source=teste')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://camp.example/">', false)
            ->assertSee('<meta property="og:url" content="https://camp.example/">', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('data-cookie-panel', false)
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('noindex', false);
    }

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://camp.example/sitemap.xml');
    $this->get('/sitemap.xml')->assertOk()
        ->assertSee('<loc>https://camp.example/</loc>', false)
        ->assertSee('<loc>https://camp.example/politica-privacidade</loc>', false)
        ->assertDontSee('/inscricao-equipe-trabalho');
});

it('excludes access-restricted registration and confirmation pages from indexing', function () {
    $this->app->instance('env', 'production');
    $settings = app(GeneralSettings::class);
    $settings->exigir_link_acesso_inscricoes_campistas = true;
    $settings->save();

    $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>'.config('app.url').'/</loc>', false);
    $this->get('/inscricao-familia')->assertForbidden()->assertSee('noindex', false);
    $this->withSession(['registration_confirmation.familia' => false])
        ->get('/inscricao/familia/confirmacao')->assertOk()
        ->assertSee('noindex', false)
        ->assertDontSee('rel="canonical"', false)
        ->assertDontSee('data-cookie-panel', false);
});

it('serves metadata without enabling indexing or analytics in local previews', function () {
    $this->get('/')->assertOk()->assertSee('noindex', false)->assertSee('data-analytics-id=""', false);
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    $this->get('/sitemap.xml')->assertNotFound();
});
