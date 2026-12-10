<?php

use App\Filament\Resources\Audits\Pages\ListAudits;
use App\Models\Audit;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\Role;
use App\Models\Tribo;
use App\Models\User;
use App\Support\Auditing\AuditValuePresenter;
use Livewire\Livewire;

it('shows a family change in Portuguese without exposing protected historical data', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Super Administrador'));
    $this->actingAs($user);
    $tribe = Tribo::create(['cor' => 'Verde']);
    $audit = Audit::create([
        'user_type' => User::class, 'user_id' => $user->id, 'event' => 'updated',
        'auditable_type' => Campista::class, 'auditable_id' => 42,
        'old_values' => ['status' => 0, 'form_data' => ['familiares' => [['nome' => 'Ana', 'data_nascimento' => '1985-04-10', 'remedio' => 'segredo antigo']]]],
        'new_values' => ['status' => 1, 'tribo_id' => $tribe->id, 'form_data' => json_encode(['familiares' => [['nome' => 'Ana', 'data_nascimento' => '1986-04-10', 'remedio' => 'segredo novo']]])],
        'url' => 'https://familia.test/convite/42/chave-do-convite?token=chave-privada',
    ]);
    Livewire::test(ListAudits::class)->call('loadTable')->searchTable('família')->assertCanSeeTableRecords([$audit]);
    $this->get('/admin/audits/'.$audit->id)->assertOk()->assertSeeText('Inscrição de família')
        ->assertSeeText('Pendente')->assertSeeText('Pago')->assertSeeText('Verde')->assertSeeText('Integrante · Ana')
        ->assertSeeText('10/04/1985')->assertSeeText('10/04/1986')
        ->assertDontSee('segredo antigo')->assertDontSee('segredo novo')->assertDontSee('chave-do-convite')->assertDontSee('chave-privada');
});

it('formats financial and permission changes using the project labels', function () {
    $rows = AuditValuePresenter::comparison([], [
        'valor' => 12590, 'forma_pagamento' => 1, 'nome' => 'Transporte', 'descricao' => 'Orçamento aprovado',
    ], Lancamento::class);
    expect(array_column($rows, 'after'))->toBe(['R$ 125,90', 'Pix', 'Transporte', 'Orçamento aprovado'])
        ->and(array_column($rows, 'label'))->toBe(['Valor', 'Forma de pagamento', 'Descrição do lançamento', 'Observação']);
    $rows = AuditValuePresenter::comparison([], ['permissions' => ['report_tribos']], Role::class);
    expect($rows[0]['after'])->toContain('Relatórios · Quadrante por tribo');
});
