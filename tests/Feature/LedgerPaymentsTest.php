<?php

use App\Actions\DeleteLancamento;
use App\Actions\RegisterLedgerPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Pages\EditLancamento;
use App\Filament\Resources\LancamentoResource\Pages\ListLancamentos;
use App\Filament\Resources\LancamentoResource\Pages\ViewLancamento;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Dashboard\FinancialDashboardData;
use App\Support\Financeiro\CashFlowQuery;
use App\Support\Financeiro\LedgerItems;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('records partial expense payments in cents while preserving the original items', function () {
    $transport = CategoriaLancamento::factory()->create(['nome' => 'Transporte']);
    $materials = CategoriaLancamento::factory()->create(['nome' => 'Materiais']);
    $operator = User::factory()->create()->assignRole('Financeiro');
    $this->actingAs($operator);
    $entry = DB::transaction(fn () => LedgerItems::save(new Lancamento, [
        'nome' => 'Viagem',
        'data' => '2026-12-01',
        'tipo' => TipoLacamento::Despesa,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'items' => [
            ['nome' => 'Pedágio', 'valor' => 2121, 'categoria_lancamento_id' => $transport->id],
            ['nome' => 'Etiquetas', 'valor' => 1001, 'categoria_lancamento_id' => $materials->id],
        ],
    ], $operator->id));

    $payment = RegisterLedgerPayment::execute($entry, 1301, FormaPagamento::Pix, date: '2026-12-02');
    $entry->refresh();
    $cash = app(CashFlowQuery::class)->totals();

    expect($payment->valor)->toBe(-1301)
        ->and($payment->items->sum('valor'))->toBe(1301)
        ->and($payment->paymentOrigin->id)->toBe($entry->id)
        ->and($entry->settlementStatus())->toBe(StatusLacamento::Parcial)
        ->and($entry->totalAmount())->toBe(3122)
        ->and($entry->paidAmount())->toBe(1301)
        ->and($entry->outstandingAmount())->toBe(1821)
        ->and($entry->items->pluck('valor_original')->all())->toBe([2121, 1001])
        ->and($cash['expenses'])->toBe(1301)
        ->and($cash['expected_payable'])->toBe(1821);

    expect(Lancamento::withSettlementStatuses([StatusLacamento::Parcial->value])->sole()->id)->toBe($entry->id)
        ->and(Lancamento::withSettlementStatuses([StatusLacamento::Pendente->value])->exists())->toBeFalse();

    expect(fn () => RegisterLedgerPayment::execute($entry, 1822, FormaPagamento::Dinheiro))
        ->toThrow(ValidationException::class);

    DB::transaction(fn () => LedgerItems::save($entry, ['nome' => 'Viagem atualizada', 'valor' => 9000], $operator->id));
    expect($entry->refresh()->nome)->toBe('Viagem atualizada')->and($entry->outstandingAmount())->toBe(1821);

    $final = RegisterLedgerPayment::execute($entry, 1821, FormaPagamento::Dinheiro);
    $entry->refresh();
    expect($final->id)->toBe($entry->id)
        ->and($entry->settlementStatus())->toBe(StatusLacamento::Pago)
        ->and($entry->paidAmount())->toBe(3122)
        ->and($entry->outstandingAmount())->toBe(0)
        ->and($entry->paymentMethodLabel())->toBe('Pix, Dinheiro')
        ->and(app(FinancialDashboardData::class)->categoryTotals([]))->toBe(['Transporte' => 2121, 'Materiais' => 1001]);
});

it('creates card repasses for the paid share only and rejects extra payment on the receipt', function () {
    $this->actingAs(User::factory()->create()->assignRole('Financeiro'));

    $entry = Lancamento::create([
        'nome' => 'Venda',
        'valor' => 7000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => '2026-12-01',
    ]);

    expect(fn () => RegisterLedgerPayment::execute($entry, 3333, FormaPagamento::Cartao, installments: 0))
        ->toThrow(ValidationException::class);
    expect($entry->refresh()->outstandingAmount())->toBe(7000);

    $payment = RegisterLedgerPayment::execute($entry, 3333, FormaPagamento::Cartao, installments: 2);

    expect($payment->recebimentosCartao)->toHaveCount(2)
        ->and($payment->recebimentosCartao->sum('valor'))->toBe(3333)
        ->and($entry->refresh()->recebimentosCartao)->toBeEmpty()
        ->and($entry->outstandingAmount())->toBe(3667);
    expect(fn () => RegisterLedgerPayment::execute($payment, 1, FormaPagamento::Pix))->toThrow(ValidationException::class);
});

it('keeps each linked registration on the corresponding item across partial payments and removal', function () {
    $this->actingAs(User::factory()->create()->assignRole('Financeiro'));

    $category = CategoriaLancamento::where('system_key', CategoriaLancamento::SYSTEM_CATEGORY_INSCRICAO)->sole();
    $firstFamily = Campista::create(['nome' => 'Família Silva']);
    $secondFamily = Campista::create(['nome' => 'Família Souza']);
    $entry = Lancamento::create([
        'nome' => 'Inscrições',
        'valor' => 300,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => today()->toDateString(),
    ]);
    $entry->items()->createMany([
        ['nome' => 'Inscrição', 'categoria_lancamento_id' => $category->id, 'campista_id' => $firstFamily->id, 'valor' => 100],
        ['nome' => 'Inscrição', 'categoria_lancamento_id' => $category->id, 'campista_id' => $secondFamily->id, 'valor' => 200],
    ]);

    $firstPayment = RegisterLedgerPayment::execute($entry, 150, FormaPagamento::Pix);
    $secondPayment = RegisterLedgerPayment::execute($entry, 60, FormaPagamento::Pix);

    expect($firstPayment->items->pluck('valor', 'campista_id')->all())->toBe([$firstFamily->id => 50, $secondFamily->id => 100])
        ->and($secondPayment->items->pluck('valor', 'campista_id')->all())->toBe([$firstFamily->id => 20, $secondFamily->id => 40]);

    DeleteLancamento::execute($firstPayment);

    expect($entry->refresh()->outstandingAmount())->toBe(240)
        ->and($entry->items->pluck('valor', 'campista_id')->all())->toBe([$firstFamily->id => 80, $secondFamily->id => 160]);
});

it('keeps the payment history visible after removing the dedicated payment editor', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Financeiro');
    $this->actingAs($operator);

    $entry = Lancamento::create([
        'nome' => 'Material do acampamento',
        'valor' => -20000,
        'tipo' => TipoLacamento::Despesa,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => today()->toDateString(),
    ]);

    Livewire::test(ListLancamentos::class)->assertTableActionDoesNotExist('registerPayment', record: $entry);
    Livewire::test(ViewLancamento::class, ['record' => $entry->id])->assertActionDoesNotExist('registerPayment');

    $this->get(LancamentoResource::getUrl('create'))
        ->assertOk()
        ->assertDontSeeText('Saldo em aberto');

    Livewire::withQueryParams(['pagamento' => 1])
        ->test(EditLancamento::class, ['record' => $entry->id])
        ->assertActionDoesNotExist('registerPayment')
        ->assertFormSet(['nome' => 'Material do acampamento'])
        ->assertFormFieldDoesNotExist('payment_amount');

    $entry->items()->createMany([
        ['nome' => 'Camisetas', 'valor' => 12000],
        ['nome' => 'Etiquetas', 'valor' => 8000],
    ]);
    $payment = RegisterLedgerPayment::execute($entry, 7500, FormaPagamento::Pix);
    expect($entry->refresh()->outstandingAmount())->toBe(12500)
        ->and($payment->items->pluck('valor', 'nome')->all())->toBe(['Camisetas' => 4500, 'Etiquetas' => 3000]);

    $this->get(LancamentoResource::getUrl('view', ['record' => $entry]))
        ->assertOk()
        ->assertSeeText('Parcialmente pago')
        ->assertSeeText('75,00')
        ->assertSeeText('125,00')
        ->assertSeeText('Histórico de pagamentos');

    $this->get(LancamentoResource::getUrl('edit', ['record' => $entry]))
        ->assertOk()
        ->assertSeeTextInOrder(['Situação registrada', 'Parcialmente pago', 'Já pago', '75,00', 'Saldo em aberto', '125,00']);
});

it('shows the saved balance when editing a ledger entry without partial payments', function (StatusLacamento $status, string $paid, string $outstanding) {
    $operator = User::factory()->create()->assignRole('Financeiro');
    $entry = Lancamento::create([
        'nome' => 'Material do acampamento',
        'valor' => -120000,
        'tipo' => TipoLacamento::Despesa,
        'status' => $status,
        'forma_pagamento' => $status === StatusLacamento::Pago ? FormaPagamento::Pix : FormaPagamento::NaoPago,
        'data' => today()->toDateString(),
    ]);

    $this->actingAs($operator)->get(LancamentoResource::getUrl('edit', ['record' => $entry]))
        ->assertOk()
        ->assertSeeTextInOrder(['Situação registrada', $status->getLabel(), 'Já pago', $paid, 'Saldo em aberto', $outstanding]);
})->with([
    'pendente' => [StatusLacamento::Pendente, '0,00', '1.200,00'],
    'pago' => [StatusLacamento::Pago, '1.200,00', '0,00'],
    'cancelado' => [StatusLacamento::Cancelado, '0,00', '0,00'],
]);

it('lets the editor detail a pending registration charge without changing its balance', function () {
    $operator = User::factory()->create()->assignRole('Financeiro');
    $this->actingAs($operator);

    $family = Campista::create(['nome' => 'Família Silva']);
    $category = CategoriaLancamento::where('system_key', CategoriaLancamento::SYSTEM_CATEGORY_INSCRICAO)->sole();
    $charge = Lancamento::create([
        'nome' => 'Inscrição Silva',
        'valor' => 20000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => today()->toDateString(),
        'categoria_lancamento_id' => $category->id,
    ]);
    $charge->forceFill(['registration_type' => $family->getMorphClass(), 'registration_id' => $family->id])->save();

    $editor = Livewire::test(EditLancamento::class, ['record' => $charge->id])
        ->assertSeeText('Itens do lançamento')
        ->fillForm(['items' => [['nome' => 'Inscrição adulta', 'valor' => '125,00']]])
        ->call('save')
        ->assertHasErrors(['data.items']);

    expect($charge->items()->exists())->toBeFalse();

    $editor->fillForm(['items' => [
        ['nome' => 'Inscrição adulta', 'valor' => '125,00', 'categoria_lancamento_id' => $category->id, 'campista_id' => $family->id],
        ['nome' => 'Inscrição infantil', 'valor' => '75,00', 'categoria_lancamento_id' => $category->id, 'campista_id' => $family->id],
    ]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($charge->refresh()->outstandingAmount())->toBe(20000)
        ->and($charge->categoria_lancamento_id)->toBe($category->id)
        ->and($charge->items->pluck('valor', 'nome')->all())->toBe(['Inscrição adulta' => 12500, 'Inscrição infantil' => 7500]);
});

it('lets financial operators correct an unpaid cancelled registration charge and its items', function (string $role) {
    $this->actingAs(User::factory()->create()->assignRole($role));

    $family = Campista::create(['nome' => 'Oliveira', 'status' => StatusInscricao::Cancelado]);
    $category = CategoriaLancamento::registrationCategoryId();
    $charge = Lancamento::create([
        'nome' => 'Família - Oliveira',
        'valor' => 40000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Cancelado,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => '2026-11-18',
        'categoria_lancamento_id' => $category,
    ]);
    $charge->forceFill(['registration_type' => $family->getMorphClass(), 'registration_id' => $family->id])->save();

    Livewire::test(EditLancamento::class, ['record' => $charge->id])
        ->assertFormFieldIsEnabled('data')
        ->assertFormFieldIsEnabled('valor')
        ->assertFormFieldIsEnabled('categoria_lancamento_id')
        ->assertFormFieldIsEnabled('items')
        ->assertFormFieldIsDisabled('status')
        ->assertFormFieldIsDisabled('forma_pagamento')
        ->fillForm([
            'data' => '2026-11-19',
            'valor' => '365,00',
            'items' => [
                ['nome' => 'Inscrição adulta', 'valor' => '250,00', 'categoria_lancamento_id' => $category, 'campista_id' => $family->id],
                ['nome' => 'Inscrição infantil', 'valor' => '115,00', 'categoria_lancamento_id' => $category, 'campista_id' => $family->id],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($charge->refresh()->totalAmount())->toBe(36500)
        ->and($charge->outstandingAmount())->toBe(0)
        ->and($charge->paidAmount())->toBe(0)
        ->and($charge->data)->toStartWith('2026-11-19')
        ->and($charge->status)->toBe(StatusLacamento::Cancelado)
        ->and($charge->registration_id)->toBe($family->id)
        ->and($charge->items->pluck('valor', 'nome')->all())->toBe(['Inscrição adulta' => 25000, 'Inscrição infantil' => 11500]);
    expect($family->refresh()->status)->toBe(StatusInscricao::Cancelado);
})->with(['Financeiro', 'Super Administrador']);
