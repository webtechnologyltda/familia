<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Pages\CreateLancamento;
use App\Filament\Resources\LancamentoResource\Pages\EditLancamento;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('shows the buyer only for expenses in the receipt and form', function (TipoLacamento $type) {
    $administrator = User::factory()->create();
    $administrator->assignRole('Super Administrador');
    $entry = Lancamento::create([
        'nome' => 'Lançamento de teste',
        'comprador' => 'Pessoa responsável pela compra',
        'data' => today(),
        'tipo' => $type,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 1000,
    ]);

    $receipt = $this->actingAs($administrator)
        ->get(LancamentoResource::getUrl('view', ['record' => $entry]))->assertOk();
    $form = Livewire::test(CreateLancamento::class)->fillForm(['tipo' => $type->value]);

    if ($type === TipoLacamento::Despesa) {
        $receipt->assertSeeText('Comprador')->assertSeeText($entry->comprador);
        $form->assertFormFieldIsVisible('comprador');
    } else {
        $receipt->assertDontSeeText('Comprador')->assertDontSeeText($entry->comprador);
        $form->assertFormFieldIsHidden('comprador');
    }
})->with(TipoLacamento::cases());

it('shows a linked family photo and record link on a payment only with registration access', function () {
    $family = Campista::create(['nome' => 'Silva', 'avatar_url' => 'foto-formulario/familia-silva.png']);
    $charge = Lancamento::create([
        'nome' => 'Cobrança vinculada',
        'data' => today(),
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 15000,
    ]);
    $charge->forceFill(['registration_type' => $family->getMorphClass(), 'registration_id' => $family->id])->save();
    $payment = Lancamento::create([
        'nome' => 'Pagamento de inscrição',
        'data' => today(),
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
        'valor' => 5000,
        'comprovante' => ['financeiro/comprovantes/pagamento.pdf'],
    ]);
    $payment->paymentOrigin()->associate($charge)->save();

    $url = LancamentoResource::getUrl('view', ['record' => $payment]);
    $registrationUrl = CampistaResource::getUrl('view', ['record' => $family]);
    $photoUrl = Storage::disk('public')->url($family->avatar_url);
    $attachmentUrl = route('financeiro.comprovante', [$payment, 0]);
    $previewUrl = route('financeiro.comprovante.preview', [$payment, 0]);

    $administrator = User::factory()->create();
    $administrator->assignRole('Super Administrador');
    $this->actingAs($administrator)->get($url)->assertOk()
        ->assertSeeText('Família Silva')
        ->assertSee($registrationUrl)
        ->assertSee($photoUrl)
        ->assertSee($attachmentUrl)
        ->assertSee($previewUrl)
        ->assertSee('Visualizar comprovante 1')
        ->assertSee('Fechar comprovante');

    $financeUser = User::factory()->create()->assignRole('Financeiro');
    $this->actingAs($financeUser)->get($url)->assertOk()
        ->assertSeeText('Família Silva')
        ->assertSee($registrationUrl)
        ->assertSee($photoUrl);

    $this->get(LancamentoResource::getUrl('edit', ['record' => $payment]))
        ->assertOk()
        ->assertSeeText('Família Silva')
        ->assertSeeText('Ver ficha da inscrição')
        ->assertSee($registrationUrl)
        ->assertSee($photoUrl);

    $ledgerViewer = User::factory()->create()->assignRole('Usuário Comum');
    $ledgerViewer->givePermissionTo('view_any_lancamento');
    $this->actingAs($ledgerViewer)->get($url)->assertOk()
        ->assertDontSeeText('Família Silva')
        ->assertDontSee($registrationUrl)
        ->assertDontSee($photoUrl)
        ->assertSee($attachmentUrl);
});

it('shows the families linked through individual items in the receipt and editor', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole('Super Administrador');
    $first = Campista::create(['nome' => 'Pereira']);
    $second = Campista::create(['nome' => 'Almeida']);
    $entry = Lancamento::create([
        'nome' => 'Inscrições reunidas',
        'data' => today(),
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 15000,
    ]);
    $entry->items()->createMany([
        ['nome' => 'Item da primeira inscrição', 'valor' => 7500, 'campista_id' => $first->id],
        ['nome' => 'Item da segunda inscrição', 'valor' => 7500, 'campista_id' => $second->id],
    ]);

    $this->actingAs($administrator);

    foreach (['view', 'edit'] as $page) {
        $this->get(LancamentoResource::getUrl($page, ['record' => $entry]))
            ->assertOk()
            ->assertSeeText('Família Pereira')->assertSeeText('Família Almeida')
            ->assertSee(CampistaResource::getUrl('view', ['record' => $first]))
            ->assertSee(CampistaResource::getUrl('view', ['record' => $second]));
    }
});

it('shows the linked registration saved by the editor', function () {
    $financeUser = User::factory()->create()->assignRole('Financeiro');
    $family = Campista::create(['nome' => 'Santos']);
    $category = CategoriaLancamento::registrationCategoryId();
    $entry = Lancamento::create([
        'nome' => 'Receita de inscrição',
        'data' => today(),
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 15000,
    ]);

    Livewire::actingAs($financeUser)
        ->test(EditLancamento::class, ['record' => $entry->id])
        ->assertDontSee('ledger-registration-summary')
        ->fillForm(['items' => [
            ['nome' => 'Inscrição', 'valor' => '150,00', 'categoria_lancamento_id' => $category, 'campista_id' => $family->id],
        ]])
        ->call('save', false)
        ->assertHasNoFormErrors()
        ->assertSee('ledger-registration-summary')
        ->assertSeeText('Família Santos');

    expect($entry->items()->sole()->campista_id)->toBe($family->id);
});

it('keeps a linked team registration private to editors without team access', function () {
    $team = EquipeTrabalho::create(['nome' => 'Soares']);
    $entry = Lancamento::create([
        'nome' => 'Contribuição de equipe',
        'data' => today(),
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 15000,
    ]);
    $entry->forceFill(['registration_type' => $team->getMorphClass(), 'registration_id' => $team->id])->save();

    $editUrl = LancamentoResource::getUrl('edit', ['record' => $entry]);
    $teamUrl = EquipeTrabalhoResource::getUrl('view', ['record' => $team]);

    $this->actingAs(User::factory()->create()->assignRole('Financeiro'))->get($editUrl)
        ->assertOk()
        ->assertDontSee('ledger-registration-summary')
        ->assertDontSee($teamUrl);

    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'))->get($editUrl)
        ->assertOk()
        ->assertSeeText('Ver ficha da inscrição')
        ->assertSee($teamUrl);
});
