<?php

use App\Livewire\CampistaForm;
use App\Livewire\EquipeTrabalhoForm;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('fills the registration address from the next CEP provider when the first fails', function (string $form) {
    Http::fake([
        'brasilapi.com.br/*' => Http::response([], 503),
        'viacep.com.br/*' => Http::response([
            'cep' => '01001-000', 'logradouro' => 'Praça da Sé', 'bairro' => 'Sé',
            'localidade' => 'São Paulo', 'uf' => 'SP',
        ]),
    ]);

    $registration = Livewire::test($form)
        ->set('data.form_data.numero', '25')
        ->set('data.form_data.ponto_referencia', 'Ao lado da igreja')
        ->set('data.form_data.cep', '01001-00')
        ->assertHasNoErrors();

    Http::assertNothingSent();

    $registration->set('data.form_data.cep', '01001-000')
        ->assertHasNoErrors()
        ->assertSet('data.form_data.rua', 'Praça da Sé')
        ->assertSet('data.form_data.bairro', 'Sé')
        ->assertSet('data.form_data.cidade', 'São Paulo')
        ->assertSet('data.form_data.estado', 'SP')
        ->assertSet('data.form_data.numero', '25')
        ->assertSet('data.form_data.ponto_referencia', 'Ao lado da igreja');

    Http::assertSentCount(2);
})->with([CampistaForm::class, EquipeTrabalhoForm::class]);

it('keeps the address editable after all CEP providers fail', function () {
    Http::fake(['*' => Http::response([], 404)]);

    Livewire::test(CampistaForm::class)
        ->set('data.form_data.rua', 'Rua das Flores')
        ->set('data.form_data.cep', '99999-999')
        ->assertHasErrors(['data.form_data.cep'])
        ->assertSet('data.form_data.rua', 'Rua das Flores')
        ->set('data.form_data.cidade', 'Navegantes')
        ->assertSet('data.form_data.cidade', 'Navegantes');

    Http::assertSentCount(3);
});
