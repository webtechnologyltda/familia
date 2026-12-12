<?php

use App\Actions\RegisterLedgerPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource\Pages\ListLancamentos;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lets finance delete only the selected independent entries after confirmation', function () {
    $user = User::factory()->create()->assignRole('Financeiro');
    [$first, $second, $other] = Lancamento::factory()->count(3)->create(['user_id' => $user->id]);

    $page = Livewire::actingAs($user)->test(ListLancamentos::class)
        ->selectTableRecords([$first, $second])
        ->mountAction(TestAction::make('delete')->table()->bulk())
        ->assertMountedActionModalSee('Excluir lançamentos selecionados');

    $this->assertModelExists($first);
    $page->callMountedAction()->assertHasNoErrors();

    $this->assertModelMissing($first);
    $this->assertModelMissing($second);
    $this->assertModelExists($other);
});

it('refuses bulk deletion outside the finance roles even with direct permissions', function (string $role) {
    $user = User::factory()->create()->assignRole($role);
    $user->givePermissionTo(['view_any_lancamento', 'delete_lancamento', 'delete_any_lancamento']);
    $entry = Lancamento::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)->test(ListLancamentos::class)
        ->selectTableRecords([$entry])
        ->assertActionHidden(TestAction::make('delete')->table()->bulk())
        ->call('mountAction', 'delete', [], ['table' => true, 'bulk' => true])
        ->call('callMountedAction');

    $this->assertModelExists($entry);
})->with(['Administrador', 'Enfermaria', 'Usuário Comum']);

it('keeps the entire finance selection when one entry is protected', function (string $link) {
    $user = User::factory()->create()->assignRole('Financeiro');
    $factory = Lancamento::factory()->state(['user_id' => $user->id]);
    $other = $factory->create();
    $entry = $factory->create($link === 'registration' ? [
        'registration_type' => (new Campista)->getMorphClass(),
        'registration_id' => Campista::create(['nome' => 'Silva'])->id,
    ] : []);
    if ($link !== 'registration') {
        $factory->create([$link => $entry->id]);
    }

    Livewire::actingAs($user)->test(ListLancamentos::class)
        ->selectTableRecords([$other, $entry])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertNotified('Nenhum lançamento foi excluído');

    $this->assertModelExists($other);
    $this->assertModelExists($entry);
})->with(['registration', 'cobranca_de', 'estorno_de']);

it('deletes overlapping selections once and restores payments on retained charges for super admins', function () {
    $user = User::factory()->create()->assignRole('Super Administrador');
    $this->actingAs($user);
    [$charge, $retained] = Lancamento::factory()->count(2)->create([
        'user_id' => $user->id, 'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente, 'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 10000,
    ]);
    $payment = RegisterLedgerPayment::execute($charge, 2500, FormaPagamento::Pix);
    $refund = Lancamento::factory()->create(['user_id' => $user->id, 'estorno_de' => $payment->id]);
    $partial = RegisterLedgerPayment::execute($retained, 3000, FormaPagamento::Pix);

    Livewire::test(ListLancamentos::class)
        ->selectTableRecords([$refund, $charge])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertHasNoErrors()
        ->filterTable('exibicao', 'parcelas')
        ->selectTableRecords([$partial])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertHasNoErrors();

    foreach ([$payment, $charge, $refund, $partial] as $entry) {
        $this->assertModelMissing($entry);
    }
    expect($retained->refresh()->valor)->toBe(10000);
});
