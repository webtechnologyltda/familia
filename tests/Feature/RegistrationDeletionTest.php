<?php

use App\Actions\RegisterLedgerPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\CampistaResource\Pages\ViewCampista;
use App\Filament\Resources\EquipeTrabalhoResource\Pages\ViewEquipeTrabalho;
use App\Filament\Resources\LancamentoResource\Pages\ViewLancamento;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\EquipeTrabalho;
use App\Models\GrupoEquipeTrabalho;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use App\Models\Tribo;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

it('deletes a registration and its financial records while preserving shared registrations and catalogs', function (bool $workTeam) {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('Super Administrador');
    $tribe = Tribo::factory()->create();
    $group = GrupoEquipeTrabalho::factory()->create();
    $category = CategoriaLancamento::factory()->create();
    $family = Campista::create(['nome' => 'Silva', 'tribo_id' => $tribe->id]);
    $team = EquipeTrabalho::create(['nome' => 'Souza', 'grupo_equipe_trabalho_id' => $group->id]);
    $team->tribo()->associate($tribe)->save();
    $registration = $workTeam ? $team : $family;
    $otherRegistration = $workTeam ? $family : $team;
    $batch = (string) Str::uuid();
    $ledger = Lancamento::factory()->state([
        'categoria_lancamento_id' => $category->id,
        'user_id' => $superadmin->id,
        'lote_pagamento' => $batch,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
    ]);
    $charge = $ledger->create([
        'registration_type' => $registration->getMorphClass(),
        'registration_id' => $registration->id,
    ]);
    $payment = $ledger->create(['cobranca_de' => $charge->id]);
    $refund = $ledger->create(['estorno_de' => $payment->id, 'tipo' => TipoLacamento::Despesa]);
    $chargeRefund = $ledger->create(['estorno_de' => $charge->id, 'tipo' => TipoLacamento::Despesa]);
    $sharedBatchEntry = $ledger->create([
        'registration_type' => $otherRegistration->getMorphClass(),
        'registration_id' => $otherRegistration->id,
    ]);
    $item = $payment->items()->create(['nome' => 'Inscrição', 'valor' => 1000, 'categoria_lancamento_id' => $category->id]);
    $receipt = RecebimentoCartao::factory()->create(['lancamento_id' => $payment->id]);

    Livewire::actingAs($superadmin)
        ->test($workTeam ? ViewEquipeTrabalho::class : ViewCampista::class, ['record' => $registration->id])
        ->assertActionVisible('delete')
        ->callAction('delete')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->assertModelMissing($registration);
    foreach ([$charge, $payment, $refund, $chargeRefund, $item, $receipt] as $removed) {
        $this->assertModelMissing($removed);
    }
    foreach ([$tribe, $group, $category, $superadmin, $otherRegistration, $sharedBatchEntry] as $retained) {
        $this->assertModelExists($retained);
    }
    expect($otherRegistration->fresh()->tribo_id)->toBe($tribe->id);
})->with([
    'família campista' => [false],
    'equipe de trabalho' => [true],
]);

it('does not expose registration deletion to other administrators even with a legacy delete permission', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole('Administrador');
    $administrator->givePermissionTo(Permission::findOrCreate('delete_campista'));
    $family = Campista::create(['nome' => 'Silva']);

    Livewire::actingAs($administrator)
        ->test(ViewCampista::class, ['record' => $family->id])
        ->assertActionHidden('delete')
        ->call('mountAction', 'delete')
        ->call('callMountedAction');

    $this->assertModelExists($family);
});

it('restores the balance and item amounts when deleting a partial payment of an open charge', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('Super Administrador');
    $this->actingAs($superadmin);
    $family = Campista::create(['nome' => 'Silva']);
    $charge = Lancamento::factory()->create([
        'registration_type' => $family->getMorphClass(),
        'registration_id' => $family->id,
        'user_id' => $superadmin->id,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 10000,
    ]);
    $charge->items()->create(['nome' => 'Inscrição', 'valor' => 10000]);
    $payment = RegisterLedgerPayment::execute($charge, 2800, FormaPagamento::Pix);
    $otherPayment = RegisterLedgerPayment::execute($charge, 1200, FormaPagamento::Pix);

    Livewire::actingAs($superadmin)
        ->test(ViewLancamento::class, ['record' => $payment->id])
        ->callAction('delete')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->assertModelMissing($payment);
    $this->assertModelExists($otherPayment);
    $this->assertModelExists($family);
    expect($charge->fresh()->valor)->toBe(8800)
        ->and($charge->items()->sole()->valor)->toBe(8800);
});
