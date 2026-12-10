<?php

use App\Filament\Pages\GeneralSettingsPage;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('publishes saved payment and contact details on both registration pages', function () {
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findByName('Super Administrador'));

    $this->actingAs($organizer)->get('/admin')
        ->assertOk()->assertSee('href="'.route('welcome').'" aria-label="Ir para o site do acampamento"', false);

    Livewire::actingAs($organizer)->test(GeneralSettingsPage::class)
        ->fillForm([
            'pix_copia_cola' => 'codigo-pix-de-teste',
            'dados_bancarios' => 'Banco da simulação',
            'telefone_atendente' => '(47) 90000-1234',
            'valor_acampamento' => '180,50',
            'valor_acampamento_infantil' => '90,75',
            'idade_maxima_valor_infantil' => 8,
            'valor_equipe_interna' => '70,00',
            'valor_equipe_externa' => '95,00',
        ])->call('save')->assertHasNoFormErrors();

    foreach (['campista', 'inscricao-equipe-trabalho'] as $route) {
        $page = $this->get(route($route))->assertOk()
            ->assertSeeText('codigo-pix-de-teste')
            ->assertSeeText('Banco da simulação')
            ->assertSee('https://wa.me/5547900001234');
        if ($route === 'campista') {
            $page->assertSeeText('180,50')->assertSeeText('90,75')
                ->assertSeeText('até 8 anos')->assertSeeText('a partir de 9 anos');
        } else {
            $page->assertSeeText('70,00')->assertSeeText('95,00');
        }
    }
});

it('shows confirmation and payment instructions only for the submitted registration', function () {
    $url = route('inscricao.confirmacao', ['tipo' => 'familia']);
    $this->get($url)->assertRedirect(route('campista'));
    $this->withSession(['registration_confirmation.familia' => false])->get($url)->assertOk()
        ->assertSeeText('Recebemos a inscrição da sua família!')->assertSeeText('Pagamento da inscrição')
        ->assertSee(route('pdf.show', ['filename' => 'termo.pdf']));
    $this->withSession(['registration_confirmation.familia' => true])->get($url)->assertOk()
        ->assertSeeText('Sua família está na lista de espera')->assertDontSeeText('Pagamento da inscrição');
    $this->withSession(['registration_confirmation.equipe' => false])->get(route('inscricao.confirmacao', ['tipo' => 'equipe']))
        ->assertOk()->assertSeeText('Equipe interna')->assertSeeText('Equipe externa')
        ->assertSee(route('pdf.show', ['filename' => 'termo_equipe.pdf']));
});

it('recalls a submitted registration after the browser session expires until another is requested', function (string $type, bool $waiting, string $page) {
    \App\Support\RegistrationConfirmation::remember($type, $waiting);
    $cookie = collect(\Illuminate\Support\Facades\Cookie::getQueuedCookies())->first(fn ($cookie) => str_starts_with($cookie->getName(), 'registration_'));
    expect($cookie)->not->toBeNull();
    session()->flush();

    $this->withCookie($cookie->getName(), $cookie->getValue());
    $this->get(route($page))->assertOk()->assertSeeText('Ver confirmação')->assertDontSee('wire:submit="submitForm"', false);
    $confirmation = route('inscricao.confirmacao', ['tipo' => $type]);
    foreach ([1, 2] as $visit) {
        $this->get($confirmation)->assertOk()->assertSeeText($waiting ? 'Sua família está na lista de espera' : 'Recebemos sua inscrição para a equipe!');
    }

    $this->get(route('inscricao.confirmacao', ['tipo' => $type === 'familia' ? 'equipe' : 'familia']))->assertRedirect();
    $this->post(route('inscricao.nova', ['tipo' => $type]))
        ->assertRedirect(route($page).'#formulario')->assertCookieExpired($cookie->getName());
})->with([
    ['familia', true, 'campista'],
    ['equipe', false, 'inscricao-equipe-trabalho'],
]);
