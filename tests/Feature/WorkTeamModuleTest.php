<?php

use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Resources\EquipeTrabalhoResource\Pages\ListEquipeTrabalhos;
use App\Filament\Resources\GrupoEquipeTrabalhos\GrupoEquipeTrabalhoResource;
use App\Filament\Resources\LancamentoResource\LinkedRegistrations;
use App\Livewire\EquipeTrabalhoForm;
use App\Models\EquipeTrabalho;
use App\Models\GrupoEquipeTrabalho;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\RegistrationAccessGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('shows the team illustration only until a family has an uploaded photo', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    $family = EquipeTrabalho::create([
        'nome' => 'Lima',
        'form_data' => ['formacoes' => 'Sim', 'foto_drive' => 'https://drive.google.com/open?id=example'],
    ]);
    $view = EquipeTrabalhoResource::getUrl('view', ['record' => $family]);
    $avatar = 'img/equipe-padrao.svg';

    expect(public_path($avatar))->toBeFile();
    Livewire::test(ListEquipeTrabalhos::class)->assertSee($avatar, false);
    $this->get($view)->assertOk()->assertSee($avatar, false)->assertSeeText('Abrir foto no Google Drive');
    expect(LinkedRegistrations::photoUrl($family))->toBe(asset($avatar))
        ->and($family->refresh()->avatar_url)->toBeNull();

    $photo = UploadedFile::fake()->image('familia.jpg')->store('foto-formulario', 'public');
    $family->update(['avatar_url' => $photo]);

    Livewire::test(ListEquipeTrabalhos::class)->assertSee(basename($photo), false)->assertDontSee($avatar, false);
    $this->get($view)->assertOk()->assertSee(basename($photo), false)->assertDontSee($avatar, false);
    expect(LinkedRegistrations::photoUrl($family))->toBe(Storage::disk('public')->url($photo));
});

it('disables team registrations and administration and restores the existing setup when reactivated', function () {
    $group = GrupoEquipeTrabalho::factory()->create();
    $link = app(RegistrationAccessGuard::class)->accessUrl('equipe_trabalho');
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findByName('Super Administrador'));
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
