<?php

use App\Filament\Dashboard;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Audit;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use STS\FilamentImpersonate\Actions\Impersonate;
use STS\FilamentImpersonate\Facades\Impersonation;

it('switches accounts from the user table and audits the session', function () {
    config(['audit.console' => true]);
    $admin = User::factory()->create()->assignRole('Super Administrador');
    $user = User::factory()->create()->assignRole('Financeiro');
    $action = TestAction::make('impersonate')->table($user);

    Livewire::actingAs($admin)->test(ListUsers::class)->call('loadTable')
        ->assertActionVisible($action)
        ->callAction($action)
        ->assertRedirect(Dashboard::getUrl(panel: 'admin'));

    $this->assertAuthenticatedAs($user);
    expect(Impersonation::getImpersonatorId())->toBe($admin->id);

    $user->update(['name' => 'Nome atualizado']);

    $this->get(route('filament-impersonate.leave'))
        ->assertRedirect(UserResource::getUrl('index', panel: 'admin'));
    $this->assertAuthenticatedAs($admin);
    expect(Impersonation::isImpersonating())->toBeFalse();

    expect(Audit::where('user_id', $user->id)->where('impersonate_id', $admin->id)->orderBy('id')->pluck('event')->all())
        ->toBe(['impersonation_started', 'updated', 'impersonation_ended']);
});

it('rejects users without authority or a valid target before changing the session', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = User::factory()->create()->assignRole('Super Administrador');
    $otherAdmin = User::factory()->create()->assignRole('Super Administrador');
    $user = User::factory()->create()->assignRole('Financeiro');
    $validTarget = User::factory()->create()->assignRole('Financeiro');
    $withoutPanelAccess = User::factory()->create();

    $this->actingAs($user);
    expect(Impersonate::make()->impersonate($validTarget))->toBeFalse();
    $this->assertAuthenticatedAs($user);

    $this->actingAs($admin);
    foreach ([$admin, $otherAdmin, $withoutPanelAccess] as $target) {
        expect(Impersonate::make()->impersonate($target))->toBeFalse();
    }
    $this->assertAuthenticatedAs($admin);
    expect(Impersonation::isImpersonating())->toBeFalse();
});
