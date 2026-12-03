<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Pages\BatchLancamentos;
use App\Filament\Resources\LancamentoResource\Pages\CreateLancamento;
use App\Filament\Resources\LancamentoResource\Pages\EditLancamento;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Dashboard\CardReceivableDashboardData;
use App\Support\Dashboard\FinancialDashboardData;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('renders the financial dashboard, ledger and batch form with the panel theme', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'Super Administrador']));
    $this->actingAs($user);
    Livewire::withoutLazyLoading();
    $this->get('/admin/financeiro')->assertOk()->assertSeeText('Receitas em caixa')->assertSeeText('Agenda detalhada dos repasses');
    $this->get(LancamentoResource::getUrl())->assertOk()->assertSeeText('A pagar');
    $this->get(LancamentoResource::getUrl('batch'))->assertOk()->assertSeeText('Registrar lote');
});

it('posts a batch atomically with a shared identifier and separates cash from pending entries', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'Super Administrador']));
    $this->actingAs($user);
    $row = ['nome' => 'Transporte', 'valor' => '1.059,95', 'tipo' => TipoLacamento::Despesa->value, 'data' => today()->toDateString(), 'status' => StatusLacamento::Pago->value, 'forma_pagamento' => FormaPagamento::Pix->value];
    Livewire::test(BatchLancamentos::class)->fillForm(['lancamentos' => [
        $row, [...$row, 'nome' => 'Doação', 'tipo' => TipoLacamento::Doacao->value, 'status' => StatusLacamento::Pendente->value],
    ]])->call('createBatch')->assertHasNoFormErrors();
    $entries = Lancamento::orderBy('id')->get();
    expect($entries->pluck('valor')->all())->toBe([-105995, 105995])
        ->and($entries->first()->lote_pagamento)->not->toBeNull()
        ->and($entries->pluck('lote_pagamento')->unique())->toHaveCount(1)
        ->and(app(CardReceivableDashboardData::class)->cashSummary([])['balance'])->toBe(-105995);
    Livewire::test(EditLancamento::class, ['record' => $entries->first()->id])
        ->assertFormSet(['valor' => '1.059,95'])
        ->fillForm(['valor' => '0,01'])->call('save')->assertHasNoFormErrors();
    expect($entries->first()->refresh()->valor)->toBe(-1);
    $this->get(LancamentoResource::getUrl('view', ['record' => $entries->first()]))->assertOk()->assertSeeText('Transporte');
});

it('restricts the financial dashboard and batch operation', function () {
    $this->actingAs(User::factory()->create());
    $this->get('/admin/financeiro')->assertForbidden();
    Livewire::test(BatchLancamentos::class)->assertForbidden();
});

it('keeps itemized totals and historical single-category launches in the same ledger', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'Super Administrador']));
    $this->actingAs($user);
    $category = CategoriaLancamento::factory()->create();
    $row = ['nome' => 'Mercado', 'tipo' => TipoLacamento::Despesa->value, 'data' => today()->toDateString(), 'status' => StatusLacamento::Pago->value, 'forma_pagamento' => FormaPagamento::Pix->value];
    Livewire::test(CreateLancamento::class)
        ->fillForm([...$row, 'items' => [
            ['nome' => 'Água', 'valor' => '21,01', 'categoria_lancamento_id' => $category->id],
            ['nome' => 'Copos', 'valor' => '8,99'],
        ]])->call('create')->assertHasNoFormErrors();
    $entry = Lancamento::firstOrFail();
    expect($entry->valor)->toBe(-3000)->and($entry->items)->toHaveCount(2);
    Livewire::test(EditLancamento::class, ['record' => $entry->id])
        ->call('save')->assertHasNoFormErrors();
    Lancamento::create([...$row, 'nome' => 'Despesa anterior', 'valor' => -300, 'categoria_lancamento_id' => $category->id]);
    $filters = ['categoria_lancamento_id' => [$category->id]];
    $dashboard = app(FinancialDashboardData::class);
    expect($dashboard->categoryTotals($filters))->toBe([$category->nome => 2401])
        ->and($dashboard->paymentMethodTotals($filters))->toBe(['Pix' => 2401])
        ->and($dashboard->categoryTotals([])['Sem categoria'])->toBe(899);
});

it('serves only attachments listed on a launch to an authorized panel user', function () {
    $disk = \Illuminate\Support\Facades\Storage::fake(config('filament.default_filesystem_disk'));
    $file = 'financeiro/comprovantes/recibo.pdf';
    $disk->put($file, 'Recibo de teste');
    $entry = Lancamento::create(['nome' => 'Inscrição', 'valor' => 20000, 'data' => today(),
        'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pago, 'forma_pagamento' => FormaPagamento::Pix, 'comprovante' => [$file]]);
    $url = route('financeiro.comprovante', [$entry, 0]);
    $user = User::factory()->create();
    $this->actingAs($user)->get($url)->assertForbidden();
    $user->assignRole(Role::create(['name' => 'Super Administrador']));
    $this->get($url)->assertDownload('recibo.pdf');
    $this->get(route('financeiro.comprovante', [$entry, 1]))->assertNotFound();
});

it('includes unpaid family charges in accounts receivable while keeping them out of cash', function () {
    Lancamento::create(['nome' => 'Cobrança familiar', 'valor' => 60000, 'data' => today(),
        'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pendente, 'forma_pagamento' => FormaPagamento::NaoPago]);
    $totals = app(\App\Support\Financeiro\CashFlowQuery::class)->totals();
    expect($totals['expected_receivable'])->toBe(60000)->and($totals['balance'])->toBe(0);
});
