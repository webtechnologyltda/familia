<?php

use App\Models\FilamentException;
use App\Models\User;
use BezhanSalleh\FilamentExceptions\Resources\ExceptionResource;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

it('hides monitoring and denies direct access to an unlisted super administrator', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate('Super Administrador'));
    config(['monitoring.access_user_ids' => []]);

    $this->actingAs($user)->get('/admin')->assertOk()->assertDontSeeText('Tecnologia e Monitoramento');

    foreach ([
        route('pulse'),
        route('horizon.index'),
        route('horizon.stats.index'),
        route('log-viewer.index'),
        route('log-viewer.hosts'),
        ExceptionResource::getUrl('index', panel: 'admin'),
    ] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('shows the monitoring tools to an allowed panel user and keeps logs and exceptions read only', function () {
    $user = User::factory()->create()->assignRole(Role::findOrCreate('Super Administrador'));
    config(['monitoring.access_user_ids' => [(string) $user->getKey()]]);

    $this->actingAs($user)->get('/admin')->assertOk()
        ->assertSeeText('Tecnologia e Monitoramento')
        ->assertSeeText('Pulse')
        ->assertSeeText('Horizon')
        ->assertSeeText('Exceções')
        ->assertSeeText('Logs da aplicação');

    foreach ([
        route('pulse'),
        route('horizon.index'),
        route('log-viewer.index'),
        route('log-viewer.hosts'),
        ExceptionResource::getUrl('index', panel: 'admin'),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    foreach (['deleteLogFile', 'deleteLogFolder', 'downloadLogFile', 'downloadLogFolder'] as $ability) {
        expect(Gate::forUser($user)->allows($ability))->toBeFalse();
    }

    expect(Gate::forUser($user)->allows('deleteAny', FilamentException::class))->toBeFalse();

    $exception = FilamentException::query()->create([
        'type' => RuntimeException::class,
        'message' => 'Falha de teste',
        'file' => __FILE__,
        'line' => __LINE__,
        'trace' => [],
        'method' => 'GET',
    ]);
    $details = ExceptionResource::getUrl('view', ['record' => $exception], panel: 'admin');
    $this->get($details)->assertOk()->assertSeeText('Falha de teste');

    config(['monitoring.access_user_ids' => []]);
    $this->get($details)->assertForbidden();
});

it('requires an authenticated user with panel access even when an id is configured', function () {
    $user = User::factory()->create();
    config(['monitoring.access_user_ids' => [(string) $user->getKey()]]);

    foreach (['pulse', 'horizon.index', 'log-viewer.index', 'log-viewer.hosts'] as $route) {
        $this->get(route($route))->assertForbidden();
    }

    $this->actingAs($user)->get(route('pulse'))->assertForbidden();
});
