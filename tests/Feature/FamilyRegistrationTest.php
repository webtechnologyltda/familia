<?php

use App\Actions\AllocateFamilyPayment;
use App\Actions\CancelFamilyRegistration;
use App\Actions\RegisterLedgerPayment;
use App\Actions\Reports\EnsureReportExportAction;
use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Filament\Resources\GrupoEquipeTrabalhos\Pages\EditGrupoEquipeTrabalho;
use App\Filament\Resources\GrupoEquipeTrabalhos\RelationManagers\EquipeTrabalhosRelationManager;
use App\Livewire\CampistaForm;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\GrupoEquipeTrabalho;
use App\Models\Lancamento;
use App\Models\Tribo;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\FamilyRegistration;
use App\Support\Reports\FamilyReportType;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

it('keeps relatives together when admitting a family from the waiting list', function () {
    $settings = app(GeneralSettings::class);
    $settings->qtd_max_vagas = 1;
    $settings->save();
    $data = ['nome' => 'Silva', 'form_data' => ['familiares' => [['nome' => 'Ana'], ['nome' => 'José']]]];
    $family = FamilyRegistration::save(new Campista, $data, public: true);
    expect($family->status)->toBe(StatusInscricao::Espera)
        ->and(Lancamento::count())->toBe(0);

    expect(fn () => FamilyRegistration::save($family, ['status' => StatusInscricao::Pendente]))
        ->toThrow(ValidationException::class);
    $settings->qtd_max_vagas = 2;
    $settings->save();
    FamilyRegistration::save($family, ['status' => StatusInscricao::Pendente]);
    expect((int) Lancamento::sole()->valor)->toBe(40000);
    FamilyRegistration::save($family, ['status' => StatusInscricao::Cancelado]);
    expect(Lancamento::sole()->status)->toBe(StatusLacamento::Cancelado);
});

it('renders administrative pages for the authorized organizer', function (string $path) {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findByName('Super Administrador'));
    $this->withoutExceptionHandling()->actingAs($admin)->get($path)->assertOk();
})->with(['/admin', '/admin/campistas', '/admin/campistas/create', '/admin/equipe-trabalhos', '/admin/equipe-trabalhos/create', '/admin/lancamentos', '/admin/lancamentos/create', '/admin/tribos', '/admin/users', '/admin/general-settings-page', '/admin/audits', '/admin/categoria-lancamentos', '/admin/categoria-lancamentos/create', '/admin/grupo-equipe-trabalhos', '/admin/family-reports', '/admin/recebimentos-cartao', '/admin/users/create', '/admin/roles']);

it('submits two relatives from the public form and charges once per family', function () {
    Storage::fake('public');
    Http::fake(['brasilapi.com.br/*' => Http::response([
        'cep' => '88000000', 'street' => 'Rua Central', 'neighborhood' => 'Centro', 'city' => 'Navegantes', 'state' => 'SC',
    ])]);
    $member = ['nome' => 'Ana Silva', 'data_nascimento' => '1991-06-12', 'parentesco' => 'Responsável pela inscrição', 'tamanho_camiseta' => 'M', 'toma_remedio' => '0', 'tem_recomendacao' => '0', 'ja_participou_retiro' => '1', 'retiros_acampamentos' => 'Retiro de jovens e acampamento de famílias'];
    $childBirthDate = today()->subYears(10)->toDateString();
    $form = Livewire\Livewire::test(CampistaForm::class)
        ->fillForm([
            'nome' => 'Silva',
            'avatar_url' => [UploadedFile::fake()->image('familia.jpg')],
            'form_data' => [
                'paroquia' => '0', 'comunidade' => '0',
                'familiares' => [$member, array_replace($member, [
                    'ja_participou_retiro' => '0', 'nome' => 'João Silva', 'data_nascimento' => $childBirthDate, 'parentesco' => 'Filhos', 'sexo' => 'M',
                    'toma_remedio' => '1', 'remedio' => 'Medicamento A às 10h',
                    'medicamento_controlado' => '1', 'tem_recomendacao' => '1',
                ])],
                'telefone_contato' => '(47) 9 1234-5678', 'cep' => '88000-000', 'rua' => 'Rua Central', 'numero' => '10',
                'bairro' => 'Centro', 'cidade' => 'Navegantes', 'estado' => 'SC',
                'aceite_termo_inscricao' => true, 'aceitar_politica_privacidade' => true,
            ],
        ]);
    $memberKey = array_key_last($form->get('data.form_data.familiares'));
    $path = 'form_data.familiares.'.$memberKey;
    $form->set('data.'.$path.'.parentesco', 'Responsável pela inscrição')
        ->call('submitForm')->assertHasFormErrors([$path.'.parentesco'])
        ->set('data.'.$path.'.parentesco', 'Filhos');
    $form->set('data.'.$path.'.data_nascimento', today()->addDay()->toDateString())
        ->call('submitForm')->assertHasFormErrors([$path.'.data_nascimento'])
        ->set('data.'.$path.'.data_nascimento', $childBirthDate);
    $form->set('data.'.$path.'.sexo', 'valor inválido')
        ->call('submitForm')->assertHasFormErrors([$path.'.sexo'])
        ->set('data.'.$path.'.sexo', 'M');
    $form->call('submitForm')->assertHasFormErrors([
        $path.'.medicamento_controlado_observacao', $path.'.recomendacao',
    ])->set('data.'.$path.'.medicamento_controlado_observacao', 'Orientação A')
        ->set('data.'.$path.'.recomendacao', 'Cuidado B')
        ->call('submitForm')->assertHasNoFormErrors()->assertSet('comprado', true)
        ->assertRedirect(route('inscricao.confirmacao', ['tipo' => 'familia']));
    $form->call('submitForm');
    $registration = Campista::sole()->form_data;
    expect((string) $registration['paroquia'])->toBe('0')->and((string) $registration['comunidade'])->toBe('0');
    $members = array_values($registration['familiares']);
    expect($members)->toHaveCount(2)
        ->and($members[0]['sexo'] ?? null)->toBeNull()
        ->and($members[1]['sexo'])->toBe('M')
        ->and($members[0]['retiros_acampamentos'])->toBe('Retiro de jovens e acampamento de famílias')
        ->and($members[1])->not->toHaveKey('retiros_acampamentos')
        ->and($members[1]['medicamento_controlado_observacao'])->toBe('Orientação A')
        ->and($members[1]['data_nascimento'])->toBe($childBirthDate)
        ->and($members[1]['recomendacao'])->toBe('Cuidado B')
        ->and(Lancamento::sole()->valor)->toBe(30000);

    $members[1]['data_nascimento'] = today()->subYears(11)->toDateString();
    FamilyRegistration::save(Campista::sole(), ['form_data' => array_replace($registration, ['familiares' => $members])]);
    expect(Lancamento::sole()->valor)->toBe(40000);
});

it('exports a printable report restricted to its organizer', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Super Administrador'));
    $export = app(EnsureReportExportAction::class)
        ->execute($user, FamilyReportType::Families, []);
    expect($export->refresh()->isReady())->toBeTrue();
    $this->actingAs($user)->get(route('admin.reports.exports.file', $export))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('admin.reports.exports.file', $export))->assertForbidden();
});

it('schedules the card installments without losing cents', function () {
    $entry = Lancamento::create(['nome' => 'Família Lima', 'tipo' => 0, 'valor' => 40001, 'status' => 1, 'data' => today(), 'forma_pagamento' => 3, 'quantidade_parcelas_cartao' => 3]);
    expect($entry->recebimentosCartao()->count())->toBe(3)
        ->and((int) $entry->recebimentosCartao()->sum('valor'))->toBe(40001);
});

it('redeems a signed invitation only once for the entire family', function () {
    $family = Campista::create(['nome' => 'Lima', 'status' => StatusInscricao::Espera, 'form_data' => ['familiares' => [['nome' => 'Ana'], ['nome' => 'Rui']]]]);
    $family->forceFill(['invitation_key' => (string) Str::uuid()])->save();
    $url = URL::temporarySignedRoute('family.invitation', now()->addHour(), ['family' => $family, 'key' => $family->invitation_key]);
    $this->get($url)->assertOk();
    $this->post($url)->assertOk();
    $this->post($url)->assertGone();
    expect($family->fresh()->status)->toBe(StatusInscricao::Pendente)->and(Lancamento::sole()->valor)->toBe(40000);
});

it('records the refund once and preserves the original receipt', function () {
    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    $family = FamilyRegistration::save(new Campista, ['nome' => 'Lima', 'form_data' => ['familiares' => [['nome' => 'Rui']]]]);
    $charge = Lancamento::sole();
    RegisterLedgerPayment::execute($charge, $charge->valor, FormaPagamento::Pix);
    CancelFamilyRegistration::execute($family, 'Desistência', true);
    CancelFamilyRegistration::execute($family, 'Desistência', true);
    expect(Lancamento::count())->toBe(2)->and((int) Lancamento::sum('valor'))->toBe(0);
});

it('renders existing family, tribe and team records', function () {
    $admin = User::factory()->create();
    $admin->assignRole(App\Models\Role::findOrCreate('Super Administrador'));
    $tribe = Tribo::create(['cor' => 'Verde', 'cor_hex' => '#15803d']);
    $data = ['nome' => 'Souza', 'form_data' => ['familiares' => [['nome' => 'Rui', 'parentesco' => 'Pai', 'Idade' => 45]]]];
    $family = Campista::create($data + ['tribo_id' => $tribe->id]);
    $team = EquipeTrabalho::create($data);
    $this->withoutExceptionHandling()->actingAs($admin);
    foreach (["/admin/campistas/{$family->id}", "/admin/campistas/{$family->id}/edit", "/admin/equipe-trabalhos/{$team->id}", "/admin/tribos/{$tribe->id}/edit", '/admin/roles'] as $path) {
        $this->get($path)->assertOk();
    }
});

it('allocates one payment across families and preserves partial receipts during edits', function () {
    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    $data = ['nome' => 'Lima', 'form_data' => ['familiares' => [['nome' => 'Ana']]]];
    $first = FamilyRegistration::save(new Campista, $data);
    $second = FamilyRegistration::save(new Campista, array_replace($data, ['nome' => 'Silva']));
    $charges = Lancamento::orderBy('id')->get();
    AllocateFamilyPayment::execute([$charges[0]->id => 10000, $charges[1]->id => 20000], FormaPagamento::Pix);
    expect($charges[0]->fresh()->valor)->toBe(10000)->and($second->fresh()->status)->toBe(StatusInscricao::Pago);
    FamilyRegistration::save($first, ['nome' => 'Lima Santos']);
    expect($charges[0]->fresh()->valor)->toBe(10000)->and((int) Lancamento::where('status', StatusLacamento::Pago)->sum('valor'))->toBe(30000);
    CancelFamilyRegistration::execute($first, 'Cancelado', true);
    expect((int) Lancamento::where('status', StatusLacamento::Pago)->sum('valor'))->toBe(20000);
});

it('prints all family reports with a legacy registration', function () {
    $organizer = User::factory()->create();
    $organizer->assignRole(Role::findByName('Super Administrador'));
    FamilyRegistration::save(new Campista, ['nome' => 'Ferreira', 'form_data' => ['familiares' => [['nome' => 'Bia']]]]);
    $reports = app(\App\Actions\Reports\ExportFamilyReportHtmlAction::class);
    foreach (FamilyReportType::cases() as $type) {
        expect($reports->output($type, [], $organizer))->toContain($type->label());
    }
});

it('preserves the pending charge when only the family contact changes', function () {
    $family = FamilyRegistration::save(new Campista, ['nome' => 'Souza', 'form_data' => ['familiares' => [['nome' => 'José']]]]);
    $original = Lancamento::sole()->valor;
    $settings = app(GeneralSettings::class);
    $settings->valor_acampamento += 1000;
    $settings->save();
    FamilyRegistration::save($family, ['form_data' => ['telefone_contato' => '123456789']]);
    expect(Lancamento::sole()->valor)->toBe($original);
});

it('charges the configured team rate for every member when linking the team to an external group', function () {
    $this->actingAs(User::factory()->create()->assignRole('Super Administrador'));
    app(GeneralSettings::class)->fill(['valor_equipe_interna' => 7050, 'valor_equipe_externa' => 9200])->save();
    $team = FamilyRegistration::save(new EquipeTrabalho, [
        'nome' => 'Souza',
        'form_data' => ['familiares' => [['nome' => 'Ana'], ['nome' => 'João']]],
    ]);
    $group = GrupoEquipeTrabalho::create(['nome' => 'Equipe externa', 'is_equipe_externa' => true]);
    expect(Lancamento::sole()->valor)->toBe(14100);

    Livewire\Livewire::test(EquipeTrabalhosRelationManager::class, [
        'ownerRecord' => $group,
        'pageClass' => EditGrupoEquipeTrabalho::class,
    ])->callAction(TestAction::make('associate')->table(), data: ['recordId' => $team->id])
        ->assertHasNoFormErrors();

    expect($team->refresh()->grupoEquipeTrabalho->is($group))->toBeTrue()
        ->and(Lancamento::sole()->valor)->toBe(18400);
});

it('validates the public family photo format and its extension', function (string $filename, string $mime, bool $accepted) {
    Storage::fake('public');
    $form = Livewire\Livewire::test(CampistaForm::class)
        ->fillForm(['avatar_url' => [UploadedFile::fake()->create($filename, 20, $mime)]])
        ->call('submitForm');

    if ($accepted) {
        $form->assertHasNoFormErrors(['avatar_url']);
    } else {
        $form->assertHasFormErrors(['avatar_url']);
    }
})->with([
    ['foto.jpg', 'image/jpeg', true],
    ['foto.jpeg', 'image/jpeg', true],
    ['foto.png', 'image/png', true],
    ['foto.webp', 'image/webp', true],
    ['foto.heic', 'image/heic', false],
    ['foto.heif', 'image/heif', false],
    ['renomeada.jpg', 'image/heic', false],
    ['renomeada.heif', 'image/jpeg', false],
    ['foto.gif', 'image/gif', false],
]);
