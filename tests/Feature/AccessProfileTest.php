<?php

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

it('provisions default profiles on migration and preserves edits on reseeding', function () {
    expect(Role::pluck('name')->all())->toEqualCanonicalizing([
        'Super Administrador', 'Administrador', 'Financeiro', 'Enfermaria', 'Usuário Comum',
    ]);

    $admin = Role::findByName('Administrador');
    $finance = Role::findByName('Financeiro');
    $health = Role::findByName('Enfermaria');

    expect($admin->hasPermissionTo('invite_waitlisted_family'))->toBeTrue()
        ->and($admin->hasPermissionTo('widget_family_checkins'))->toBeTrue()
        ->and($admin->hasPermissionTo('report_health'))->toBeFalse()
        ->and($admin->hasPermissionTo('allocate_family_payment'))->toBeFalse()
        ->and($finance->hasPermissionTo('allocate_family_payment'))->toBeTrue()
        ->and($finance->hasPermissionTo('view_any_campista'))->toBeFalse()
        ->and($health->hasPermissionTo('report_enfermagem'))->toBeTrue()
        ->and($health->hasPermissionTo('update_campista'))->toBeFalse()
        ->and(Role::findByName('Usuário Comum')->permissions)->toBeEmpty();

    $admin->revokePermissionTo('widget_family_checkins');
    $this->seed(PermissionSeeder::class);
    expect($admin->fresh()->hasPermissionTo('widget_family_checkins'))->toBeFalse()
        ->and(Role::count())->toBe(5);
});

it('manages a custom profile and applies its selected reports', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('Super Administrador'));
    Livewire::actingAs($admin)->test(CreateRole::class)
        ->fillForm(['name' => 'Coordenação das tribos', 'access' => ['report-typo']])
        ->call('create')->assertHasErrors();
    Livewire::actingAs($admin)->test(CreateRole::class)
        ->fillForm(['name' => 'Coordenação das tribos', 'access' => ['page_family_reports', 'report_tribos']])
        ->call('create')->assertHasNoFormErrors();

    $role = Role::findByName('Coordenação das tribos');
    $role->givePermissionTo(Permission::findOrCreate('legacy_grant'));
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user)->get('/admin/family-reports')->assertOk();
    $this->get('/admin/relatorios/previa/tribos')->assertOk();
    $this->get('/admin/relatorios/previa/fichas')->assertForbidden();
    $this->get('/admin/roles/create')->assertForbidden();
    $this->get("/admin/roles/{$role->id}/edit")->assertForbidden();

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->id])
        ->assertFormSet(['access' => ['page_family_reports', 'report_tribos']])
        ->fillForm(['access' => ['report_camisetas']])->call('save')->assertHasNoFormErrors();
    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['legacy_grant', 'report_camisetas']);
    $this->actingAs($admin)->get('/admin/roles/'.$admin->roles->first()->id.'/edit')->assertForbidden();
    $this->get('/admin/roles/'.$role->id)->assertOk()->assertSeeText('legacy_grant');
    expect($admin->can('delete', $role))->toBeTrue()
        ->and($admin->can('delete', $admin->roles->first()))->toBeFalse();

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->id])
        ->fillForm(['access' => []])->call('save')->assertHasNoFormErrors();
    expect($role->fresh()->permissions->pluck('name')->all())->toBe(['legacy_grant']);
    $this->actingAs($user)->get('/admin/relatorios/previa/camisetas')->assertForbidden();

    Livewire::actingAs($admin)->test(EditRole::class, ['record' => $role->id])->callAction('delete')->assertRedirect();
    expect($role->fresh())->toBeNull()
        ->and($user->fresh()->roles)->toBeEmpty();
});

it('limits mobile shortcuts to permitted destinations and marks the current page', function () {
    $health = User::factory()->create()->assignRole('Enfermaria');
    $response = $this->actingAs($health)->get('/admin/campistas')->assertOk();

    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $navigation = '//nav[@aria-label="Navegação rápida"]';

    expect($xpath->query($navigation.'//a[@href="'.url('/admin/campistas').'" and @aria-current="page"]')->length)->toBe(1)
        ->and($xpath->query($navigation.'//a[@href="'.url('/admin/lancamentos').'"]')->length)->toBe(0)
        ->and($xpath->query($navigation.'//button[@aria-controls="fi-main-sidebar"]')->length)->toBe(1);
});
