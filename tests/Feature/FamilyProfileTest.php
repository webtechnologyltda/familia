<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\CampistaResource\Pages\EditCampista;
use App\Filament\Resources\CampistaResource\Pages\ListCampistas;
use App\Filament\Resources\TriboResource\Pages\EditTribo;
use App\Filament\Resources\TriboResource\RelationManagers\CampistasRelationManager;
use App\Filament\Resources\LancamentoResource;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\Role;
use App\Models\Tribo;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\FamilyRegistration;
use App\Support\RegistrationExports\RegistrationExportData;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('shows the registration tariff per member and its total only to finance and administrators', function () {
    $settings = app(GeneralSettings::class);
    $settings->idade_maxima_valor_infantil = 10;
    $settings->valor_acampamento_infantil = 9125;
    $settings->valor_acampamento = 20375;
    $settings->save();

    $family = FamilyRegistration::save(new Campista, [
        'nome' => 'Mendes',
        'form_data' => ['familiares' => [
            'younger' => ['nome' => 'Lia', 'data_nascimento' => today()->subYearsNoOverflow(10)->toDateString()],
            'older' => ['nome' => 'Caio', 'data_nascimento' => today()->subYearsNoOverflow(11)->toDateString()],
        ]],
    ]);
    $url = CampistaResource::getUrl('view', ['record' => $family]);
    expect(Lancamento::where('registration_id', $family->id)->sole()->valor)->toBe(29500);

    foreach (['Administrador', 'Financeiro', 'Super Administrador'] as $role) {
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSeeTextInOrder([
                'Lia', 'Valor do integrante', 'R$ 91,25', 'Tarifa infantil',
                'Caio', 'Valor do integrante', 'R$ 203,75', 'Tarifa geral',
                'Total calculado da inscrição', 'R$ 295,00',
            ]);
        expect(array_values(RegistrationExportData::columns($user)))
            ->not->toContain('Valor do integrante', 'Total calculado da inscrição');
    }

    $nurse = User::factory()->create()->assignRole('Enfermaria');
    $this->actingAs($nurse)->get($url)->assertOk()
        ->assertSeeText('Lia')
        ->assertDontSeeText('Valor do integrante')
        ->assertDontSeeText('Total calculado da inscrição');
});

it('lists only the ledger entries linked to the family for users with ledger access', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole('Administrador');
    $nurse = User::factory()->create();
    $nurse->assignRole('Enfermaria');
    $family = Campista::create(['nome' => 'Silva']);
    $otherFamily = Campista::create(['nome' => 'Pereira']);
    $entries = Lancamento::factory()->state([
        'user_id' => null,
        'tipo' => TipoLacamento::Receita,
        'status' => StatusLacamento::Pendente,
        'forma_pagamento' => FormaPagamento::NaoPago,
        'valor' => 20000,
    ]);
    $charge = $entries->create(['nome' => 'Cobrança da família', 'registration_type' => $family->getMorphClass(), 'registration_id' => $family->id]);
    $payment = $entries->create(['nome' => 'Pagamento da família', 'cobranca_de' => $charge->id, 'status' => StatusLacamento::Pago]);
    $shared = $entries->create(['nome' => 'Recebimento conjunto']);
    $shared->items()->createMany([
        ['nome' => 'Silva', 'campista_id' => $family->id, 'valor' => 6500],
        ['nome' => 'Pereira', 'campista_id' => $otherFamily->id, 'valor' => 13500],
    ]);
    $entries->create(['nome' => 'Cobrança de outra família', 'registration_type' => $otherFamily->getMorphClass(), 'registration_id' => $otherFamily->id]);

    $url = CampistaResource::getUrl('view', ['record' => $family]);
    $this->actingAs($administrator)->get($url)->assertOk()
        ->assertSeeText('Lançamentos vinculados')
        ->assertSeeText('R$ 65,00')
        ->assertSee(LancamentoResource::getUrl('view', ['record' => $charge]))
        ->assertSee(LancamentoResource::getUrl('view', ['record' => $payment]))
        ->assertSee(LancamentoResource::getUrl('view', ['record' => $shared]))
        ->assertDontSeeText('Cobrança de outra família');

    $this->actingAs($nurse)->get($url)->assertOk()
        ->assertDontSeeText('Lançamentos vinculados')
        ->assertDontSeeText('Recebimento conjunto');
});

it('updates one family member in the editor and shows both members on the registration sheet', function () {
    Storage::fake('public');
    Http::fake(['brasilapi.com.br/api/cep/v2/*' => Http::response([], 404)]);
    $photo = UploadedFile::fake()->image('familia.jpg')->store('foto-formulario', 'public');
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findOrCreate('Super Administrador'));
    $this->actingAs($organizer);
    $member = [
        'nome' => 'Ana Lima', 'data_nascimento' => today()->subYearsNoOverflow(34)->toDateString(), 'parentesco' => 'Mãe', 'tamanho_camiseta' => 'M',
        'toma_remedio' => false, 'tem_recomendacao' => false, 'ja_participou_retiro' => true,
    ];
    $family = Campista::create([
        'nome' => 'Lima', 'avatar_url' => $photo,
        'form_data' => [
            'familiares' => [$member, array_replace($member, ['nome' => 'Luís Lima', 'parentesco' => 'Filhos', 'data_nascimento' => null, 'Idade' => 8])],
            'telefone_contato' => '(47) 99999-1111', 'cep' => '88370-000', 'rua' => 'Rua das Flores',
            'numero' => '12', 'bairro' => 'Centro', 'cidade' => 'Navegantes', 'estado' => 'SC',
        ],
    ]);

    $editor = Livewire::test(EditCampista::class, ['record' => $family->getRouteKey()])
        ->assertFormFieldDoesNotExist('avatar_url');
    $second = array_key_last($editor->get('data.form_data.familiares'));
    $editor->set('data.avatar_url', 'foto-formulario/foto-antiga.jpg')
        ->set("data.form_data.familiares.$second.data_nascimento", today()->subYearsNoOverflow(9)->toDateString())
        ->call('save')->assertHasNoFormErrors();

    expect($family->fresh()->avatar_url)->toBe($photo);

    $this->get("/admin/campistas/{$family->id}")->assertOk()
        ->assertSeeText('Ana Lima')->assertSeeText('34 anos')->assertSeeText('Luís Lima')
        ->assertSeeText('9 anos')->assertSeeText('Rua das Flores')->assertSee('aria-label="Editar inscrição"', false)
        ->assertSee('aria-label="Ampliar foto da família"', false)
        ->assertSee('<dialog class="family-sheet-photo-dialog"', false)
        ->assertSee(Storage::disk('public')->url($photo));
});

it('shows the tribe flag, attendance and map only when the address matches the postal data', function () {
    $organizer = User::factory()->create()->assignRole('Super Administrador');
    $tribe = Tribo::create(['cor' => 'Azul', 'cor_hex' => '#0060e6']);
    $address = ['rua' => 'Praça da Sé', 'cep' => '01001-000', 'cidade' => 'São Paulo', 'estado' => 'SP'];
    $family = Campista::create([
        'nome' => 'Silva', 'tribo_id' => $tribe->id, 'presenca' => true, 'form_data' => $address,
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'cep.awesomeapi.com.br/json/01001000' => Http::failedConnection(),
        'brasilapi.com.br/api/cep/v2/01001000' => Http::response([
            'cep' => '01001000', 'street' => 'Praça da Sé', 'city' => 'São Paulo', 'state' => 'SP',
            'location' => ['coordinates' => ['latitude' => -23.5475, 'longitude' => -46.63611]],
        ]),
    ]);

    $this->actingAs($organizer);
    $url = CampistaResource::getUrl('view', ['record' => $family]);
    $this->get($url)->assertOk()
        ->assertSee('color:#0060e6', false)
        ->assertSeeTextInOrder(['Tribo', 'Azul', 'Presença', 'Confirmada'])
        ->assertSee('https://www.openstreetmap.org/export/embed.html?', false)
        ->assertSeeText('Localização aproximada pelo CEP');

    $family->update(['form_data' => array_replace($address, ['rua' => 'Outra rua'])]);
    $this->get($url)->assertOk()->assertSeeText('Endereço não encontrado no mapa.')
        ->assertDontSee('openstreetmap.org/export/embed.html');

    $family->update(['form_data' => []]);
    $this->get($url)->assertOk()->assertSeeText('Endereço não informado')
        ->assertDontSee('openstreetmap.org/export/embed.html');
    Http::assertSentCount(2);
});

it('assigns, changes and clears the tribe directly on a family row', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Super Administrador'));
    $family = Campista::create(['nome' => 'Lima']);
    $list = Livewire::actingAs($user)->test(ListCampistas::class)->call('loadTable');
    foreach (['Azul', 'Verde'] as $color) {
        $tribe = Tribo::create(['cor' => $color]);
        $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, (string) $tribe->id);
        expect((int) $family->refresh()->tribo_id)->toBe($tribe->id);
    }

    $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, '999999');
    expect((int) $family->refresh()->tribo_id)->toBe($tribe->id);
    $list->call('updateTableColumnState', 'tribo_id', (string) $family->id, '');
    expect($family->refresh()->tribo_id)->toBeNull();
});

it('keeps the tribe read-only for users who may only list families', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('view_any_campista'));
    $family = Campista::create(['nome' => 'Lima']);
    $tribe = Tribo::create(['cor' => 'Azul']);

    Livewire::actingAs($user)->test(ListCampistas::class)->call('loadTable')
        ->assertCanSeeTableRecords([$family])
        ->call('updateTableColumnState', 'tribo_id', (string) $family->id, (string) $tribe->id);
    expect($family->refresh()->tribo_id)->toBeNull();
});

it('keeps payment fields out of registration editing for every administrator', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole('Administrador');
    $superAdministrator = User::factory()->create();
    $superAdministrator->assignRole('Super Administrador');
    $this->actingAs($administrator);
    $family = FamilyRegistration::save(new Campista, [
        'nome' => 'Oliveira',
        'form_data' => ['familiares' => [['nome' => 'Ana']]],
    ]);
    expect(Lancamento::sole()->user_id)->toBeNull();

    foreach ([$administrator, $superAdministrator] as $user) {
        Livewire::actingAs($user)->test(ListCampistas::class)->call('loadTable')
            ->assertCanSeeTableRecords([$family])
            ->assertActionDoesNotExist(TestAction::make('Pago')->table($family));

        Livewire::test(EditCampista::class, ['record' => $family->id])
            ->assertFormFieldDoesNotExist('forma_pagamento')
            ->assertFormFieldDoesNotExist('dia_pagamento')
            ->assertFormFieldDoesNotExist('form_data.comprovante')
            ->assertFormFieldDoesNotExist('form_data.comprovante_nome');

        expect(fn () => FamilyRegistration::save($family, ['status' => StatusInscricao::Pago, 'forma_pagamento' => FormaPagamento::Pix]))
            ->toThrow(HttpException::class);
        expect(fn () => FamilyRegistration::save($family, ['form_data' => ['comprovante_nome' => 'Alterado']]))
            ->toThrow(HttpException::class);
    }

    $family = FamilyRegistration::save($family, ['nome' => 'Oliveira Silva']);
    expect($family->nome)->toBe('Oliveira Silva')
        ->and($family->status)->toBe(StatusInscricao::Pendente)
        ->and($family->forma_pagamento)->toBeNull();
});

it('links selected families from the tribe without removing families already linked', function () {
    $user = User::factory()->create()->assignRole('Administrador');
    $tribe = Tribo::create(['cor' => 'Azul']);
    $previousTribe = Tribo::create(['cor' => 'Verde']);
    $existing = Campista::create(['nome' => 'Silva', 'tribo_id' => $tribe->id]);
    $unassigned = Campista::create(['nome' => 'Lima']);
    $toMove = Campista::create(['nome' => 'Costa', 'tribo_id' => $previousTribe->id]);

    Livewire::actingAs($user)->test(CampistasRelationManager::class, [
        'ownerRecord' => $tribe,
        'pageClass' => EditTribo::class,
    ])->callAction(TestAction::make('associateFamilies')->table(), data: [
        'familyIds' => [(string) $unassigned->id, (string) $toMove->id],
    ])->assertHasNoFormErrors()
        ->assertCanSeeTableRecords([$existing, $unassigned, $toMove]);

    expect($tribe->campistas()->count())->toBe(3)
        ->and($toMove->fresh()->tribo_id)->toBe($tribe->id)
        ->and($unassigned->fresh()->tribo_id)->toBe($tribe->id)
        ->and($previousTribe->campistas()->count())->toBe(0);
});

it('requires permission to assign families even for users who can edit the tribe', function () {
    $user = User::factory()->create()->assignRole('Usuário Comum');
    $user->givePermissionTo(['update_tribo', 'view_any_campista']);
    $tribe = Tribo::create(['cor' => 'Verde']);

    Livewire::actingAs($user)->test(CampistasRelationManager::class, [
        'ownerRecord' => $tribe,
        'pageClass' => EditTribo::class,
    ])->assertActionHidden(TestAction::make('associateFamilies')->table());
});
