<?php

use App\Enums\LiberacaoInscricoesStatusEnum as RegistrationStatus;
use App\Livewire\CampistaForm;
use App\Models\Campista;
use App\Settings\GeneralSettings;
use App\Support\FamilyRegistration;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('renders the fixed status in both public family entry points and stops an open form from submitting', function (RegistrationStatus $status, string $heading) {
    $settings = app(GeneralSettings::class);
    $settings->liberacao_inscricoes_status = RegistrationStatus::LIBERADO->value;
    $settings->liberacao_inscricoes_bloco = '<p>Observação antiga das inscrições</p>';
    $settings->save();

    $this->get(route('campista'))->assertOk()->assertSee('wire:submit="submitForm"', false);
    $openedForm = Livewire::test(CampistaForm::class);

    $settings->liberacao_inscricoes_status = $status->value;
    $settings->save();

    foreach (['welcome', 'campista'] as $route) {
        $this->get(route($route))->assertOk()
            ->assertSeeText($heading)
            ->assertDontSee('wire:submit="submitForm"', false)
            ->assertDontSee('id="pagamento"', false)
            ->assertDontSeeText('Observação antiga das inscrições');
    }

    $openedForm->call('submitForm')
        ->assertSeeText($heading)
        ->assertDontSee('wire:submit="submitForm"', false);

    expect(fn () => FamilyRegistration::save(new Campista, [], public: true))
        ->toThrow(ValidationException::class, 'As inscrições estão fechadas.');
    expect(Campista::count())->toBe(0);
})->with([
    'trancadas' => [RegistrationStatus::TRANCADO, 'Inscrições temporariamente trancadas'],
    'encerradas' => [RegistrationStatus::ENCERRADO, 'Inscrições encerradas'],
]);
