<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\Audits\Pages\ViewAudit;
use App\Filament\Resources\CategoriaLancamentoResource\Pages\EditCategoriaLancamento;
use App\Filament\Resources\GrupoEquipeTrabalhos\Pages\ListGrupoEquipeTrabalhos;
use App\Filament\Resources\LancamentoResource\Pages\ViewLancamento;
use App\Filament\Resources\RecebimentoCartaos\Pages\ViewRecebimentoCartao;
use App\Filament\Resources\TriboResource\Pages\EditTribo;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\Audit;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\EquipeTrabalho;
use App\Models\GrupoEquipeTrabalho;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use App\Models\Tribo;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->superAdmin = User::factory()->create()->assignRole('Super Administrador');
    $this->financeUser = User::factory()->create()->assignRole('Financeiro');
});

it('removes a tribe and a user while preserving registrations and entries', function () {
    $tribe = Tribo::factory()->create();
    $owner = User::factory()->create();
    $family = Campista::factory()->create(['tribo_id' => $tribe->id, 'user_id' => $owner->id]);
    $entry = Lancamento::factory()->create(['user_id' => $owner->id]);

    Livewire::actingAs($this->superAdmin)->test(EditTribo::class, ['record' => $tribe->id])
        ->callAction('delete')->assertRedirect();
    Livewire::test(EditUser::class, ['record' => $owner->id])->callAction('delete')->assertRedirect();

    expect($tribe->fresh())->toBeNull()
        ->and($owner->fresh())->toBeNull()
        ->and($family->fresh()->tribo_id)->toBeNull()
        ->and($family->fresh()->user_id)->toBeNull()
        ->and($entry->fresh()->user_id)->toBeNull();
});

it('removes a shared category while keeping the associated entries and items', function () {
    $category = CategoriaLancamento::factory()->create();
    $entry = Lancamento::factory()->create(['categoria_lancamento_id' => $category->id, 'user_id' => null]);
    $item = $entry->items()->create(['nome' => 'Material', 'valor' => 100, 'categoria_lancamento_id' => $category->id]);

    Livewire::actingAs($this->financeUser)->test(EditCategoriaLancamento::class, ['record' => $category->id])
        ->assertActionHidden('delete');
    Livewire::actingAs($this->superAdmin)->test(EditCategoriaLancamento::class, ['record' => $category->id])
        ->callAction('delete')->assertRedirect();

    expect($category->fresh())->toBeNull()
        ->and($entry->fresh()->categoria_lancamento_id)->toBeNull()
        ->and($item->fresh()->categoria_lancamento_id)->toBeNull();
});

it('permanently removes a deleted work team group while keeping its registrations', function () {
    $group = GrupoEquipeTrabalho::factory()->create();
    $team = EquipeTrabalho::create(['nome' => 'Silva', 'grupo_equipe_trabalho_id' => $group->id]);
    $group->delete();

    Livewire::actingAs($this->superAdmin)->test(ListGrupoEquipeTrabalhos::class)
        ->filterTable('deleted_at', true)
        ->callAction(TestAction::make('forceDelete')->table($group));

    expect(GrupoEquipeTrabalho::withTrashed()->find($group->id))->toBeNull()
        ->and($team->fresh()->grupo_equipe_trabalho_id)->toBeNull();
});

it('exposes deletion for linked entries, card receipts, and audit records to a super administrator', function () {
    $family = Campista::create(['nome' => 'Origens']);
    $entry = Lancamento::factory()->create([
        'registration_type' => $family->getMorphClass(), 'registration_id' => $family->id,
        'user_id' => null, 'tipo' => TipoLacamento::Receita, 'status' => StatusLacamento::Pendente, 'forma_pagamento' => FormaPagamento::Pix,
    ]);
    $receipt = RecebimentoCartao::factory()->create(['lancamento_id' => $entry->id]);
    Audit::recordEvent($family, 'created');
    $audit = Audit::where('auditable_type', $family->getMorphClass())->where('auditable_id', $family->id)->firstOrFail();

    Livewire::actingAs($this->financeUser)->test(ViewLancamento::class, ['record' => $entry->id])->assertActionHidden('delete');
    Livewire::test(ViewRecebimentoCartao::class, ['record' => $receipt->id])->assertActionHidden('delete');

    Livewire::actingAs($this->superAdmin)->test(ViewRecebimentoCartao::class, ['record' => $receipt->id])
        ->callAction('delete')->assertRedirect();
    Livewire::test(ViewAudit::class, ['record' => $audit->id])->callAction('delete')->assertRedirect();
    Livewire::test(ViewLancamento::class, ['record' => $entry->id])->callAction('delete')->assertRedirect();

    expect($receipt->fresh())->toBeNull()
        ->and($audit->fresh())->toBeNull()
        ->and($entry->fresh())->toBeNull()
        ->and($family->fresh())->not->toBeNull();
});
