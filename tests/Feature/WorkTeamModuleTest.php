<?php

use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Resources\GrupoEquipeTrabalhos\GrupoEquipeTrabalhoResource;
use App\Livewire\EquipeTrabalhoForm;
use App\Models\GrupoEquipeTrabalho;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\RegistrationAccessGuard;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('disables team registrations and administration and restores the existing setup when reactivated', function () {
    $group = GrupoEquipeTrabalho::factory()->create();
    $link = app(RegistrationAccessGuard::class)->accessUrl('equipe_trabalho');
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::create(['name' => 'Super Administrador']));
    $this->actingAs($organizer);

    $settings = app(GeneralSettings::class);
    $settings->redirecionamento_pagina_inicial_inscricoes = 'equipe_trabalho';
    $settings->save();
    $openedForm = Livewire::test(EquipeTrabalhoForm::class);

    Livewire::test(GeneralSettingsPage::class)
        ->set('data.equipe_trabalho_habilitada', false)
        ->call('save')->assertHasNoFormErrors();

    $this->get('/')->assertOk()->assertSeeText('Inscrição da família');
    $this->get(route('inscricao-equipe-trabalho'))->assertNotFound();
    $this->get($link)->assertNotFound();
    $openedForm->call('submitForm')->assertNotFound();
    $this->get(EquipeTrabalhoResource::getUrl('index'))->assertForbidden();
    $this->get(GrupoEquipeTrabalhoResource::getUrl('index'))->assertForbidden();
    $this->get('/admin')->assertDontSeeText('Grupos de equipe de trabalho');

    Livewire::test(GeneralSettingsPage::class)
        ->set('data.equipe_trabalho_habilitada', true)
        ->call('save')->assertHasNoFormErrors();

    $this->get('/')->assertRedirect(route('inscricao-equipe-trabalho'));
    $this->get($link)->assertRedirect(route('inscricao-equipe-trabalho'));
    $this->get(route('inscricao-equipe-trabalho'))->assertOk();
    $this->get(GrupoEquipeTrabalhoResource::getUrl('index'))->assertOk()->assertSeeText($group->nome);
});
