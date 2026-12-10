<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\CategoriaLancamentoResource;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Pages\BatchLancamentos;
use App\Filament\Resources\LancamentoResource\Pages\CreateLancamento;
use App\Filament\Resources\LancamentoResource\Pages\EditLancamento;
use App\Models\CategoriaLancamento;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Dashboard\CardReceivableDashboardData;
use App\Support\Dashboard\FinancialDashboardData;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('renders the financial dashboard, ledger and batch form with the panel theme', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $this->actingAs($user);
    Livewire::withoutLazyLoading();
    $this->get('/admin/financeiro')->assertOk()->assertSeeText('Receitas em caixa')->assertSeeText('Agenda detalhada dos repasses');
    $this->get(LancamentoResource::getUrl())->assertOk()->assertSeeText('A pagar')->assertSeeText('Descrição do lançamento');
    $this->get(LancamentoResource::getUrl('batch'))->assertOk()->assertSeeText('Registrar lote')
        ->assertSeeText('Descrição do lançamento')->assertSeeText('Observação');
});

it('renders direct ledger actions as buttons with icons and accessible tooltips', function () {
    $operator = User::factory()->create()->assignRole('Financeiro');
    Lancamento::factory()->create(['user_id' => $operator->id]);

    Livewire::withoutLazyLoading();
    $response = $this->actingAs($operator)->get(LancamentoResource::getUrl())->assertOk();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    $buttons = (new DOMXPath($document))->query('//*[@aria-label="Editar" and @x-tooltip and contains(concat(" ", normalize-space(@class), " "), " fi-btn ")]');

    expect($buttons->length)->toBeGreaterThan(0)
        ->and(trim($buttons->item(0)->textContent))->toBe('');
});

it('uses the enum color on payment icons in the ledger form', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));

    Livewire::actingAs($user)->test(CreateLancamento::class)
        ->assertFormFieldExists('forma_pagamento', function (Select $field): bool {
            $options = $field->getOptions();

            foreach (FormaPagamento::cases() as $method) {
                expect($options[$method->value])
                    ->toContain('fi-color-'.$method->getColor(), 'color:var(--text,currentColor)');
            }

            expect($field->getOptionLabel())->toBe($options[FormaPagamento::NaoPago->value]);

            return true;
        });
});

it('posts a batch atomically with a shared identifier and separates cash from pending entries', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $this->actingAs($user);
    $row = ['nome' => 'Transporte', 'descricao' => 'Orçamento aprovado', 'valor' => '1.059,95', 'tipo' => TipoLacamento::Despesa->value, 'data' => today()->toDateString(), 'status' => StatusLacamento::Pago->value, 'forma_pagamento' => FormaPagamento::Pix->value];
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
    $this->get(LancamentoResource::getUrl('view', ['record' => $entries->first()]))->assertOk()
        ->assertSeeText('Descrição do lançamento')->assertSeeText('Transporte')
        ->assertSeeText('Observação')->assertSeeText('Orçamento aprovado');
});

it('restricts the financial dashboard and batch operation', function () {
    $this->actingAs(User::factory()->create());
    $this->get('/admin/financeiro')->assertForbidden();
    Livewire::test(BatchLancamentos::class)->assertForbidden();
});

it('keeps itemized totals and historical single-category launches in the same ledger', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $this->actingAs($user);
    $category = CategoriaLancamento::factory()->create([
        'nome' => 'Materiais & apoio', 'cor' => '#254f74', 'icone' => 'heroicon-o-truck',
    ]);
    $row = ['nome' => 'Mercado', 'tipo' => TipoLacamento::Despesa->value, 'data' => today()->toDateString(), 'status' => StatusLacamento::Pago->value, 'forma_pagamento' => FormaPagamento::Pix->value];
    Livewire::test(CreateLancamento::class)
        ->fillForm([...$row, 'items' => [
            ['nome' => 'Água', 'valor' => '21,01', 'categoria_lancamento_id' => $category->id],
            ['nome' => 'Copos', 'valor' => '8,99'],
        ]])->call('create')->assertHasNoFormErrors();
    $entry = Lancamento::firstOrFail();
    expect($entry->valor)->toBe(-3000)->and($entry->items)->toHaveCount(2);
    $this->get(LancamentoResource::getUrl('view', ['record' => $entry]))
        ->assertOk()
        ->assertSee('background-color:#254f74', false)
        ->assertSee('title="Materiais &amp; apoio"', false)
        ->assertSeeText('Sem categoria');
    Livewire::test(EditLancamento::class, ['record' => $entry->id])
        ->call('save')->assertHasNoFormErrors();
    Lancamento::create([...$row, 'nome' => 'Despesa anterior', 'valor' => -300, 'categoria_lancamento_id' => $category->id]);
    $filters = ['categoria_lancamento_id' => [$category->id]];
    $dashboard = app(FinancialDashboardData::class);
    expect($dashboard->categoryTotals($filters))->toBe([$category->nome => 2401])
        ->and($dashboard->categoryBreakdown($filters))->toBe([['label' => $category->nome, 'color' => '#254f74', 'amount' => 2401]])
        ->and($dashboard->paymentMethodTotals($filters))->toBe(['Pix' => 2401])
        ->and($dashboard->categoryTotals([])['Sem categoria'])->toBe(899);
});

it('links each registration item to its selected family when creating and editing a launch', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $this->actingAs($user);

    $category = CategoriaLancamento::registrationCategoryId();
    $first = Campista::create(['nome' => 'Família teste Alves']);
    $second = Campista::create(['nome' => 'Família teste Souza']);
    $items = [
        ['nome' => 'Primeiro item', 'valor' => '25,00', 'categoria_lancamento_id' => $category, 'campista_id' => $first->id],
        ['nome' => 'Segundo item', 'valor' => '50,00', 'categoria_lancamento_id' => $category, 'campista_id' => $second->id],
    ];

    Livewire::test(CreateLancamento::class)
        ->assertDontSeeText('Inscrição vinculada')
        ->fillForm([
            'nome' => 'Receita por inscrição',
            'tipo' => TipoLacamento::Receita->value,
            'status' => StatusLacamento::Pendente->value,
            'forma_pagamento' => FormaPagamento::NaoPago->value,
            'items' => $items,
        ])
        ->assertSeeText('Inscrição vinculada')
        ->call('create')->assertHasNoFormErrors();

    $entry = Lancamento::sole();
    expect($entry->registration_id)->toBeNull()
        ->and($entry->items->pluck('campista_id')->all())->toBe([$first->id, $second->id]);

    $this->get(LancamentoResource::getUrl('view', ['record' => $entry]))
        ->assertOk()
        ->assertSeeText($first->nome)
        ->assertSeeText($second->nome);

    $editor = Livewire::test(EditLancamento::class, ['record' => $entry->id]);
    $selectedFamilies = collect($editor->get('data.items'))->pluck('campista_id')->map(fn ($id): int => (int) $id);
    expect($selectedFamilies->all())->toBe([$first->id, $second->id]);
    $editor->call('save')->assertHasNoFormErrors();

    expect($entry->refresh()->items->pluck('campista_id')->all())->toBe([$first->id, $second->id]);

    $items[0]['categoria_lancamento_id'] = null;
    Livewire::test(EditLancamento::class, ['record' => $entry->id])
        ->fillForm(['items' => $items])
        ->call('save')->assertHasNoFormErrors();

    expect($entry->refresh()->items->pluck('campista_id')->all())->toBe([null, $second->id]);

    $second->delete();
    expect($entry->refresh()->items->pluck('campista_id')->all())->toBe([null, null]);
});

it('uses configured registration rates in categories and new ledger items', function () {
    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    $settings = app(GeneralSettings::class);
    $settings->fill([
        'idade_maxima_valor_infantil' => 8,
        'valor_acampamento_infantil' => 7545,
        'valor_acampamento' => 21080,
        'valor_equipe_interna' => 6350,
        'valor_equipe_externa' => 9250,
    ])->save();
    $family = Campista::create(['nome' => 'Silva', 'form_data' => ['familiares' => [
        ['data_nascimento' => today()->subYearsNoOverflow(8)->toDateString()],
        ['data_nascimento' => today()->subYearsNoOverflow(9)->toDateString()],
        ['Idade' => 35],
    ]]]);

    $this->get(CategoriaLancamentoResource::getUrl())->assertOk()
        ->assertSeeText('Até 8 anos · R$ 75,45')
        ->assertSeeText('A partir de 9 anos · R$ 210,80')
        ->assertSeeText('Equipe interna · R$ 63,50')
        ->assertSeeText('Equipe externa · R$ 92,50');

    $fromFamily = Livewire::withQueryParams(['inscricao' => $family->id])->test(CreateLancamento::class);
    expect(collect($fromFamily->get('data.items'))->sole()['valor'])->toBe('497,05');

    $entry = Livewire::test(CreateLancamento::class)->fillForm(['tipo' => TipoLacamento::Receita->value]);
    $item = 'data.items.'.array_key_first($entry->get('data.items'));
    $entry->set($item.'.categoria_lancamento_id', CategoriaLancamento::registrationCategoryId())
        ->set($item.'.campista_id', $family->id)
        ->assertSet($item.'.valor', '497,05')
        ->set($item.'.categoria_lancamento_id', CategoriaLancamento::where('system_key', CategoriaLancamento::SYSTEM_CATEGORY_CONTRIBUICAO_EQUIPE_TRABALHO)->value('id'))
        ->assertSet($item.'.campista_id', null)
        ->set($item.'.tarifa_equipe', 'interna')
        ->assertSet($item.'.valor', '63,50')
        ->set($item.'.tarifa_equipe', 'externa')
        ->assertSet($item.'.valor', '92,50');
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
    $user->assignRole(Role::findByName('Super Administrador'));
    $this->get($url)->assertDownload('recibo.pdf');
    $this->get(route('financeiro.comprovante', [$entry, 1]))->assertNotFound();
});

it('includes unpaid family charges in accounts receivable while keeping them out of cash', function () {
    Lancamento::create(['nome' => 'Cobrança familiar', 'valor' => 60000, 'data' => today(),
        'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pendente, 'forma_pagamento' => FormaPagamento::NaoPago]);
    $totals = app(\App\Support\Financeiro\CashFlowQuery::class)->totals();
    expect($totals['expected_receivable'])->toBe(60000)->and($totals['balance'])->toBe(0);
});

it('reconciles partially paid launches across the ledger dashboard and reports', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $family = Campista::create(['nome' => 'Família Andrade', 'status' => StatusInscricao::Pendente]);
    $charge = Lancamento::create(['nome' => 'Cobrança familiar', 'valor' => 14000, 'data' => today()->subDays(2),
        'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pendente, 'forma_pagamento' => FormaPagamento::NaoPago]);
    $charge->forceFill(['registration_type' => $family->getMorphClass(), 'registration_id' => $family->id])->save();
    $payment = Lancamento::create(['nome' => $charge->nome, 'valor' => 6000, 'data' => today(),
        'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pago, 'forma_pagamento' => FormaPagamento::Pix]);
    $payment->forceFill(['cobranca_de' => $charge->id])->save();

    $totals = app(\App\Support\Financeiro\CashFlowQuery::class)->totals();
    $cash = app(CardReceivableDashboardData::class);
    $dashboard = app(FinancialDashboardData::class);
    $filters = ['status' => [StatusLacamento::Parcial->value], 'data_inicio' => today()->toDateString(), 'forma_pagamento' => [FormaPagamento::Pix->value]];

    expect($totals['balance'])->toBe(6000)
        ->and($totals['expected_receivable'])->toBe(14000)
        ->and($cash->cashSummary($filters)['revenue'])->toBe(6000)
        ->and($cash->cashDailyFlow($filters)[today()->format('d/m/Y')]['revenue'])->toBe(6000)
        ->and($dashboard->queryForFilters($filters)->pluck('id')->all())->toBe([$charge->id])
        ->and($dashboard->categoryTotals($filters))->toBe(['Sem categoria' => 6000])
        ->and($dashboard->paymentMethodTotals($filters))->toBe(['Pix' => 6000]);

    $this->actingAs($user)->get('/admin/relatorios/previa/pagamentos')->assertOk()
        ->assertSeeText('Família Andrade')->assertSeeText('Parcialmente pago')->assertSeeTextInOrder(['R$ 200,00', 'R$ 60,00', 'R$ 140,00']);
    $this->get('/admin/relatorios/previa/inadimplencia')->assertOk()
        ->assertSeeText('Família Andrade')->assertSeeTextInOrder(['R$ 200,00', 'R$ 60,00', 'R$ 140,00']);
    Livewire::withoutLazyLoading();
    $this->get('/admin/financeiro')->assertOk()
        ->assertSeeText('Cobrança familiar')->assertSeeText('Parcialmente pago')
        ->assertSeeTextInOrder(['R$ 200,00', 'R$ 60,00', 'R$ 140,00']);

    $charge->update(['status' => StatusLacamento::Cancelado]);
    Lancamento::create(['nome' => 'Estorno - Família Andrade', 'valor' => -6000, 'data' => today(),
        'tipo' => TipoLacamento::Despesa, 'status' => StatusLacamento::Pago, 'forma_pagamento' => FormaPagamento::Pix]);
    expect($cash->cashSummary([])['balance'])->toBe(0);

    foreach ([today()->subDay(), today()->addDay()] as $date) {
        Lancamento::create(['nome' => 'Receita fora do período', 'valor' => 100, 'data' => $date,
            'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pago, 'forma_pagamento' => FormaPagamento::Pix]);
    }

    expect($cash->cashSummary(['data_inicio' => today()->toDateString(), 'data_fim' => today()->toDateString()])['revenue'])->toBe(6000);
});
