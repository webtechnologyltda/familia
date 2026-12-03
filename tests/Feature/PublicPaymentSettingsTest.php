<?php

use App\Filament\Pages\GeneralSettingsPage;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('publishes saved payment and contact details on both registration pages', function () {
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::create(['name' => 'Super Administrador']));

    $this->actingAs($organizer)->get('/admin')
        ->assertOk()->assertSee('href="'.route('welcome').'" aria-label="Ir para o site do acampamento"', false);

    Livewire::actingAs($organizer)->test(GeneralSettingsPage::class)
        ->fillForm([
            'pix_copia_cola' => 'codigo-pix-de-teste',
            'dados_bancarios' => 'Banco da simulação',
            'telefone_atendente' => '(47) 90000-1234',
            'valor_acampamento' => '180,50',
            'valor_equipe_interna' => '70,00',
            'valor_equipe_externa' => '95,00',
        ])->call('save')->assertHasNoFormErrors();

    foreach (['campista', 'inscricao-equipe-trabalho'] as $route) {
        $page = $this->get(route($route))->assertOk()
            ->assertSeeText('codigo-pix-de-teste')
            ->assertSeeText('Banco da simulação')
            ->assertSee('https://wa.me/5547900001234');
        if ($route === 'campista') {
            $page->assertSeeText('180,50');
        } else {
            $page->assertSeeText('70,00')->assertSeeText('95,00');
        }
    }
});
