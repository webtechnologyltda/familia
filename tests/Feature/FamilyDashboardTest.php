<?php

use App\Enums\StatusInscricao;
use App\Filament\Widgets\FamilyRegistrationChart;
use App\Models\Campista;
use App\Models\Tribo;
use App\Models\User;
use App\Support\Dashboard\FamilyDashboardData;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('shows the existing dashboard and the seven additional registration charts', function () {
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findByName('Super Administrador'));
    Livewire::withoutLazyLoading();

    $this->actingAs($organizer)->get('/admin')->assertOk()
        ->assertSeeTextInOrder([
            'Resumo das inscrições', 'Situação das inscrições', 'Inscrições por cidade',
            'Inscrições por dia', 'Check-in das famílias', 'Distribuição por tribo',
            'Camisetas por tamanho', 'Integrantes por faixa etária',
            'Participação anterior em retiros', 'Paróquias e comunidades',
        ]);
});

it('counts registrations by family and operational supplies and demographics by member', function () {
    $tribe = Tribo::create(['cor' => 'Verde', 'cor_hex' => '#32795e']);
    $members = [
        ['Idade' => '0', 'tamanho_camiseta' => '2', 'ja_participou_retiro' => false],
        ['idade' => 66, 'tamanho_camiseta' => 'O', 'tamanho_camiseta_outro' => 'XGG',
            'ja_participou_retiro' => '1', 'paroquia' => '1', 'comunidade' => '0'],
    ];
    $family = fn ($status, $people, $attributes = []) => Campista::create([
        'nome' => 'Família', 'status' => $status, 'form_data' => ['familiares' => $people], ...$attributes,
    ]);
    $family(StatusInscricao::Pago, $members, ['presenca' => true, 'tribo_id' => $tribe->id]);
    $family(StatusInscricao::Pago, [], ['presenca' => false]);
    $family(StatusInscricao::Pendente, [['nome' => 'Cadastro antigo']]);
    $family(StatusInscricao::Cancelado, $members);
    $family(StatusInscricao::Espera, $members);

    $data = app(FamilyDashboardData::class);
    $distribution = $data->memberDistributions();
    expect($data->registrationsByDay())->toHaveCount(30)
        ->and($data->registrationsByDay()[today()->format('d/m')])->toBe(5)
        ->and($data->checkIns())->toBe(['Aguardando chegada' => 1, 'Presença confirmada' => 1])
        ->and($data->tribes()->sum('total'))->toBe(3)
        ->and($distribution['ages'])->toBe(['0–11 anos' => 1, '60 anos ou mais' => 1, 'Não informada' => 1])
        ->and($distribution['shirts'])->toMatchArray(['2' => 1, 'XGG' => 1, 'Não informado' => 1])
        ->and($distribution['retreats'])->toMatchArray(['Primeira participação' => 1, 'Já participou' => 1, 'Não informado' => 1])
        ->and($distribution['communities'])->toMatchArray(['Não informada' => 2, 'Santa Luzia · Santa Luzia - Machados' => 1]);
});

it('restricts registration charts to users allowed to view families', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(FamilyRegistrationChart::class, ['metric' => 'shirts'])
        ->assertForbidden();
});

it('requires the check-in widget permission separately from listing families', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('view_any_campista');

    Livewire::actingAs($user)->test(FamilyRegistrationChart::class, ['metric' => 'checkins'])
        ->assertForbidden();

    $user->givePermissionTo('widget_family_checkins');
    Livewire::actingAs($user)->test(FamilyRegistrationChart::class, ['metric' => 'checkins'])
        ->assertSeeText('Check-in das famílias');
});

it('shows individual health observations only to the health team', function () {
    $members = [
        ['nome' => 'Ana', 'toma_remedio' => '1', 'remedio' => 'Medicamento A às 9h', 'medicamento_controlado' => '1', 'medicamento_controlado_observacao' => 'Orientação A'],
        ['nome' => 'Bia', 'tem_recomendacao' => true, 'recomendacao' => 'Cuidado B'],
        ['nome' => 'Sem cuidado', 'toma_remedio' => '0', 'remedio' => 'Texto desativado'],
        ['nome' => 'Cadastro antigo', 'toma_remedio' => '1', 'remedio' => 'Medicamento antigo'],
    ];
    Campista::create(['nome' => 'Silva', 'status' => StatusInscricao::Pago, 'form_data' => ['familiares' => $members]]);
    Campista::create(['nome' => 'Cancelada', 'status' => StatusInscricao::Cancelado, 'form_data' => ['familiares' => $members]]);
    $user = User::factory()->create();
    $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('view_any_campista'));
    Livewire::actingAs($user)->test(\App\Filament\Widgets\FamilyHealthTable::class)->assertForbidden();
    $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('report_health'));
    Livewire::actingAs($user)->test(\App\Filament\Widgets\FamilyHealthTable::class)
        ->assertSeeText('Medicamento A às 9h')->assertSeeText('Sim · Orientação A')->assertSeeText('Cuidado B')
        ->assertSeeText('Medicamento antigo')->assertSeeText('Não informado')
        ->assertDontSeeText('Texto desativado')->assertDontSeeText('Cancelada');
});
