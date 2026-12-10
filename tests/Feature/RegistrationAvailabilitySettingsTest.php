<?php

use App\Enums\LiberacaoInscricoesStatusEnum;
use App\Filament\Pages\GeneralSettingsPage;
use App\Models\User;
use App\Settings\GeneralSettings;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('saves the family registration status without editing the former content block', function (LiberacaoInscricoesStatusEnum $status) {
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findByName('Super Administrador'));
    $settings = app(GeneralSettings::class);
    $settings->liberacao_inscricoes_bloco = '<p>Conteúdo anterior</p>';
    $settings->save();

    Livewire::actingAs($organizer)->test(GeneralSettingsPage::class)
        ->assertFormFieldDoesNotExist('liberacao_inscricoes_bloco')
        ->fillForm([
            'qtd_max_vagas' => 250,
            'liberacao_inscricoes_status' => $status->value,
        ])
        ->call('save')->assertHasNoFormErrors();

    expect($settings->refresh()->liberacao_inscricoes_status)->toBe($status->value)
        ->and($settings->qtd_max_vagas)->toBe(250)
        ->and($settings->liberacao_inscricoes_bloco)->toBe('<p>Conteúdo anterior</p>');
})->with([LiberacaoInscricoesStatusEnum::TRANCADO, LiberacaoInscricoesStatusEnum::ENCERRADO]);
