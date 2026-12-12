<?php

use App\Actions\AllocateFamilyPayment;
use App\Actions\RegisterLedgerPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Pages\GeneralSettingsPage;
use App\Filament\Resources\CampistaResource\Pages\ViewCampista;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Pages\BatchLancamentos;
use App\Filament\Resources\LancamentoResource\Pages\CreateLancamento;
use App\Filament\Resources\LancamentoResource\Pages\ListLancamentos;
use App\Filament\Resources\LancamentoResource\Pages\ViewLancamento;
use App\Filament\Resources\RecebimentoCartaos\Pages\ListRecebimentoCartaos;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\LedgerItems;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('lets administrators consult finance but prevents payment operations even with direct permissions', function () {
    $administrator = User::factory()->create()->assignRole('Administrador');
    $administrator->givePermissionTo(['create_lancamento', 'update_lancamento', 'delete_lancamento', 'allocate_family_payment', 'reconcile_recebimento_cartao']);

    $entry = Lancamento::create([
        'nome' => 'Material do acampamento',
        'valor' => 20000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => today(),
    ]);
    $cardEntry = Lancamento::create([
        'nome' => 'Venda de camisetas',
        'valor' => 30000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pago,
        'forma_pagamento' => FormaPagamento::Cartao,
        'data' => today(),
    ]);
    $receipt = $cardEntry->recebimentosCartao()->firstOrFail();

    $this->actingAs($administrator)->get('/admin/financeiro')->assertOk();
    $this->get('/admin/lancamentos')->assertOk();
    $this->get("/admin/lancamentos/{$entry->id}")->assertOk()->assertSeeText('Saldo em aberto');
    $this->get("/admin/lancamentos/{$entry->id}/edit")->assertForbidden();
    $this->get("/admin/lancamentos/{$entry->id}/edit?pagamento=1")->assertForbidden();
    $this->get('/admin/lancamentos/create')->assertForbidden();
    $this->get('/admin/lancamentos/lote')->assertForbidden();
    $this->get('/admin/lancamentos/create?inscricao=1')->assertForbidden();
    $this->get("/admin/recebimentos-cartao/{$receipt->id}")->assertOk();

    Livewire::test(ViewLancamento::class, ['record' => $entry->id])
        ->assertActionDoesNotExist('registerPayment');
    Livewire::test(ListLancamentos::class)->assertActionHidden('ratear');
    Livewire::test(ListRecebimentoCartaos::class)->assertTableActionHidden('conciliar', $receipt);

    expect($administrator->can('registerPayment', $entry))->toBeFalse()
        ->and($administrator->can('reconcile', $receipt))->toBeFalse()
        ->and($entry->refresh()->paidAmount())->toBe(0);

    expect(fn () => LedgerItems::save(new Lancamento, [], $administrator->id))->toThrow(AuthorizationException::class)
        ->and(fn () => RegisterLedgerPayment::execute($entry, 20000, FormaPagamento::Pix))->toThrow(AuthorizationException::class)
        ->and(fn () => AllocateFamilyPayment::execute([$entry->id => 20000], FormaPagamento::Pix))->toThrow(AuthorizationException::class);
    expect($entry->fresh()->status)->toBe(StatusLacamento::Pendente);

    $financeiro = User::factory()->create()->assignRole('Financeiro');
    Livewire::actingAs($financeiro)->test(ListRecebimentoCartaos::class)
        ->assertTableActionVisible('conciliar', $receipt);
});

it('checks the current role when a previously opened batch form is submitted', function () {
    $operator = User::factory()->create()->assignRole('Financeiro');
    $form = Livewire::actingAs($operator)->test(BatchLancamentos::class);

    $operator->syncRoles(['Administrador']);

    $form->call('createBatch')->assertForbidden();
    expect(Lancamento::count())->toBe(0);
});

it('opens a financial entry with its original registration selected and requires a valid linked item', function () {
    $finance = User::factory()->create()->assignRole('Financeiro');
    $family = Campista::create(['nome' => 'Silva']);
    $other = Campista::create(['nome' => 'Almeida']);
    $category = CategoriaLancamento::registrationCategoryId();

    $this->actingAs($finance)->get(LancamentoResource::getUrl('create', ['inscricao' => PHP_INT_MAX]))->assertNotFound();
    $form = Livewire::actingAs($finance)->withQueryParams(['inscricao' => $family->id])->test(CreateLancamento::class)
        ->assertFormSet(['nome' => 'Família - Silva', 'tipo' => TipoLacamento::Receita]);
    $item = array_values($form->get('data.items'))[0];
    expect((int) $item['categoria_lancamento_id'])->toBe($category)
        ->and((int) $item['campista_id'])->toBe($family->id)
        ->and($item['valor'])->toBeNull();

    $items = [['nome' => 'Inscrição', 'categoria_lancamento_id' => $category, 'campista_id' => $other->id, 'valor' => '35,00']];
    $form->fillForm(['items' => $items])->call('create')->assertHasErrors(['data.items']);
    expect(Lancamento::count())->toBe(0);

    $items[0]['campista_id'] = $family->id;
    $form->fillForm(['items' => $items])->call('create')->assertHasNoFormErrors();
    $entry = Lancamento::sole();
    expect($entry->valor)->toBe(3500)
        ->and($entry->items()->sole()->campista_id)->toBe($family->id);
});

it('shows the registration shortcut only to permitted financial operators', function () {
    $family = Campista::create(['nome' => 'Silva']);
    $administrator = User::factory()->create()->assignRole('Administrador');
    $administrator->givePermissionTo('create_lancamento');
    $finance = User::factory()->create()->assignRole('Financeiro');
    $finance->givePermissionTo(['view_any_campista', 'view_campista']);
    $superAdmin = User::factory()->create()->assignRole('Super Administrador');

    Livewire::actingAs($administrator)->test(ViewCampista::class, ['record' => $family->id])
        ->assertActionHidden('createFamilyLedgerEntry');

    foreach ([$finance, $superAdmin] as $operator) {
        Livewire::actingAs($operator)->test(ViewCampista::class, ['record' => $family->id])
            ->assertActionVisible('createFamilyLedgerEntry')
            ->assertActionHasUrl('createFamilyLedgerEntry', LancamentoResource::getUrl('create', ['inscricao' => $family->id]));
    }
});

it('shows the family photo, code and surname in registration options', function () {
    $operator = User::factory()->create()->assignRole('Financeiro');
    $family = Campista::create(['nome' => 'Almeida & Freitas', 'avatar_url' => 'familias/foto-demonstracao.jpg']);
    $familyWithoutPhoto = Campista::create(['nome' => 'Silva']);

    $form = Livewire::actingAs($operator)->withQueryParams(['inscricao' => $family->id])->test(CreateLancamento::class);
    $item = array_key_first($form->get('data.items'));

    $form->assertFormFieldExists("items.{$item}.campista_id", function (Select $field) use ($family, $familyWithoutPhoto): bool {
        $option = $field->getSearchResults('Freitas')[$family->id];

        expect($option)->toMatch('/<img[^>]+foto-demonstracao\.jpg[^>]*>.*#'.$family->id.'.*Almeida &amp; Freitas/s');
        expect($field->getSearchResults('#'.$family->id))->toBe([$family->id => $option]);
        expect($field->getOptionLabel())->toBe($option);
        expect($field->getSearchResults('Silva')[$familyWithoutPhoto->id])->toContain('img/familia-padrao.svg');

        return true;
    });
});

it('preserves payment settings when a non-financial administrator changes other settings', function () {
    $administrator = User::factory()->create()->assignRole('Administrador');
    $administrator->givePermissionTo('page_GeneralSettingsPage');
    $settings = app(GeneralSettings::class);
    $originalPix = $settings->pix_copia_cola;
    $originalLimit = $settings->cartao_maximo_parcelas;

    Livewire::actingAs($administrator)->test(GeneralSettingsPage::class)
        ->assertFormFieldIsDisabled('pix_copia_cola')
        ->assertFormFieldIsDisabled('cartao_maximo_parcelas')
        ->set('data.pix_copia_cola', 'Pix alterado')
        ->set('data.cartao_maximo_parcelas', 1)
        ->set('data.qtd_max_vagas', 250)
        ->call('save')->assertHasNoFormErrors();

    expect($settings->pix_copia_cola)->toBe($originalPix)
        ->and($settings->cartao_maximo_parcelas)->toBe($originalLimit)
        ->and($settings->qtd_max_vagas)->toBe(250);
});

it('requires the existing family payment permission to allocate a payment', function () {
    $role = Role::findByName('Financeiro');
    $role->revokePermissionTo('allocate_family_payment');
    $operator = User::factory()->create()->assignRole($role);
    $family = Campista::create(['nome' => 'Família Lima']);
    $charge = Lancamento::create([
        'nome' => 'Inscrição Lima',
        'valor' => 20000,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'data' => today(),
    ]);
    $charge->forceFill(['registration_type' => $family->getMorphClass(), 'registration_id' => $family->id])->save();

    $this->actingAs($operator)->get("/admin/lancamentos/{$charge->id}/edit")->assertOk();
    Livewire::test(ListLancamentos::class)->assertActionHidden('ratear');
    expect(fn () => AllocateFamilyPayment::execute([$charge->id => 20000], FormaPagamento::Pix))
        ->toThrow(AuthorizationException::class);
});
