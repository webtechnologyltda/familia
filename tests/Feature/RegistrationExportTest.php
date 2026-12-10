<?php

use App\Actions\Reports\EnsureReportExportAction;
use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Jobs\GenerateReportExport;
use App\Filament\Pages\FamilyReports;
use App\Filament\Resources\CampistaResource\Pages\ListCampistas;
use App\Filament\Resources\CampistaResource\Pages\ViewCampista;
use App\Models\Campista;
use App\Models\ReportExport;
use App\Models\Tribo;
use App\Models\User;
use App\Support\RegistrationExports\RegistrationExportData;
use App\Support\Reports\FamilyReportType;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

function finishRequestedRegistrationExport(): ReportExport
{
    $export = ReportExport::latest('id')->firstOrFail();
    expect($export->isPendingOrProcessing())->toBeTrue();
    Queue::assertPushed(GenerateReportExport::class, fn (GenerateReportExport $job): bool => $job->reportExportId === $export->id);
    Storage::disk('local')->assertMissing($export->file_path);

    app()->call([new GenerateReportExport($export->id), 'handle']);

    return $export->refresh();
}

it('exports only the selected categories of sensitive data from the registration', function () {
    Queue::fake([GenerateReportExport::class]);
    Storage::fake('local');
    $admin = User::factory()->create();
    $admin->assignRole('Super Administrador');
    $family = Campista::create([
        'nome' => 'Silva',
        'status' => StatusInscricao::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
        'dia_pagamento' => '2026-12-09',
        'form_data' => ['familiares' => [['nome' => 'Ana', 'tem_recomendacao' => true, 'recomendacao' => 'Cuidado exclusivo']]],
    ]);
    $component = Livewire::actingAs($admin)->test(ViewCampista::class, ['record' => $family->id]);
    $filename = "inscricao-{$family->id}.xlsx";
    $download = function (ReportExport $export): string {
        $path = tempnam(sys_get_temp_dir(), 'registration-test-');
        file_put_contents($path, Storage::disk($export->disk)->get($export->file_path));
        $zip = new ZipArchive;
        try {
            expect($zip->open($path))->toBeTrue();

            return $zip->getFromName('xl/worksheets/sheet1.xml');
        } finally {
            $zip->close();
            unlink($path);
        }
    };

    $component->mountAction('exportarInscricao')->callMountedAction()->assertNoFileDownloaded();
    $standard = finishRequestedRegistrationExport();
    expect($standard->filename)->toBe($filename);
    expect($download($standard))->toContain('Silva', 'Ana', 'autoFilter')->not->toContain('Cuidado exclusivo', 'Pix');

    $component->callAction('exportarInscricao', data: [
        'format' => 'xlsx',
        'columns' => [
            'identificacao' => ['family_name'],
            'contato_e_endereco' => [],
            'participacao' => [],
            'integrantes' => ['member_name'],
            'saude' => ['recommendation'],
            'pagamento' => ['payment_method'],
        ],
        'save_defaults' => true,
    ])->assertNoFileDownloaded();

    $sensitive = finishRequestedRegistrationExport();
    expect($download($sensitive))->toContain('Cuidado exclusivo', 'Pix')->not->toContain('09/12/2026')
        ->and($admin->fresh()->registration_export_columns)->toEqualCanonicalizing(['family_name', 'member_name', 'recommendation', 'payment_method']);
    $this->get(route('admin.reports.exports.file', $sensitive))->assertOk()
        ->assertDownload($filename);

    $admin->syncRoles(['Administrador']);
    expect(fn () => RegistrationExportData::selectedColumns($admin->fresh(), ['recommendation']))->toThrow(HttpException::class);
    $this->actingAs($admin->fresh())->get(route('admin.reports.exports.file', $sensitive))->assertForbidden();
    Livewire::actingAs($admin->fresh())->test(ViewCampista::class, ['record' => $family->id])
        ->mountAction('exportarInscricao')->callMountedAction()->assertNoFileDownloaded();
    expect($download(finishRequestedRegistrationExport()))->not->toContain('Cuidado exclusivo');
});

it('renders six family members on a single PDF page and continues larger registrations', function (int $members, int $pages) {
    Queue::fake([GenerateReportExport::class]);
    Storage::fake('local');
    $admin = User::factory()->create()->assignRole('Super Administrador');
    $photo = 'foto-formulario/demo-inscricoes/familia.webp';
    Storage::fake('public')->put($photo, file_get_contents(database_path('seeders/assets/family-registration-demo/retrato-01.webp')));
    $tribe = Tribo::create(['cor' => 'Azul', 'cor_hex' => '#0060e6']);
    $family = Campista::create([
        'nome' => 'Silva',
        'avatar_url' => $photo,
        'tribo_id' => $tribe->id,
        'presenca' => true,
        'status' => StatusInscricao::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
        'form_data' => [
            'telefone_contato' => '(47) 99999-1111',
            'telefone_contato1' => '(47) 99999-2222',
            'cep' => '88370-000',
            'rua' => 'Rua das Palmeiras',
            'numero' => '123',
            'bairro' => 'Centro',
            'cidade' => 'Navegantes',
            'estado' => 'SC',
            'familiares' => array_map(fn (int $number) => [
                'nome' => 'Integrante da Família '.$number,
                'data_nascimento' => '1992-04-10',
                'parentesco' => 'Filho',
                'sexo' => 'M',
                'tamanho_camiseta' => 'M',
                'ja_participou_retiro' => true,
                'retiros_acampamentos' => 'Retiro de Jovens de Navegantes em 2025.',
                'toma_remedio' => true,
                'remedio' => 'Um comprimido depois do café.',
                'medicamento_controlado' => false,
                'tem_recomendacao' => true,
                'recomendacao' => 'Respeitar a recomendação de alimentação.',
            ], range(1, $members)),
        ],
    ]);

    Livewire::actingAs($admin)->test(ViewCampista::class, ['record' => $family->id])
        ->callAction('exportarInscricao', data: [
            'format' => 'pdf',
            'columns' => [
                'saude' => ['takes_medication', 'medication', 'controlled_medication', 'has_recommendation', 'recommendation'],
                'pagamento' => ['status', 'payment_method'],
            ],
        ])
        ->assertNoFileDownloaded();

    $export = finishRequestedRegistrationExport();
    $pdf = Storage::disk('local')->get($export->file_path);
    $this->get(route('admin.reports.exports.file', $export))
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload("inscricao-{$family->id}.pdf");
    expect($pdf)->toStartWith('%PDF-')->toContain('/DCTDecode');
    expect(preg_match_all('~/Type\s+/Page\b~', $pdf))->toBe($pages);
})->with([[6, 1], [7, 2]]);

it('only projects the portrait, tribe colour and presence for selected registration columns', function () {
    $admin = User::factory()->create()->assignRole('Super Administrador');
    $tribe = Tribo::create(['cor' => 'Azul', 'cor_hex' => '#0060e6']);
    $family = Campista::create([
        'nome' => 'Silva',
        'avatar_url' => 'foto-formulario/demo-inscricoes/familia.webp',
        'tribo_id' => $tribe->id,
        'presenca' => true,
    ]);
    $project = fn (array $columns): array => collect(RegistrationExportData::records($admin, collect([$family]), $columns))->sole();

    expect($project(['photo' => 'Foto da família', 'tribe' => 'Tribo', 'presence' => 'Presença confirmada']))
        ->toMatchArray([
            'photo' => $family->avatar_url,
            'tribe_color' => '#0060e6',
            'family' => ['photo' => 'Sim', 'tribe' => 'Azul', 'presence' => 'Sim'],
        ])
        ->and($project(['family_name' => 'Sobrenome da família']))
        ->toMatchArray(['photo' => null, 'tribe_color' => null, 'family' => ['family_name' => 'Silva']]);

    $family->avatar_url = 'foto-formulario/../documento.jpg';
    expect($project(['photo' => 'Foto da família'])['photo'])->toBeNull();
});

it('starts each selected family on its own PDF page when exporting in bulk', function () {
    Queue::fake([GenerateReportExport::class]);
    Storage::fake('local');
    $admin = User::factory()->create()->assignRole('Super Administrador');
    $first = Campista::create(['nome' => 'Silva']);
    $second = Campista::create(['nome' => 'Souza']);
    Campista::create(['nome' => 'Oliveira']);

    Livewire::actingAs($admin)->test(ListCampistas::class)->call('loadTable')
        ->selectTableRecords([$first, $second])
        ->callAction(TestAction::make('exportar')->table()->bulk(), data: ['format' => 'pdf'])
        ->assertNoFileDownloaded();

    $export = finishRequestedRegistrationExport();
    expect($export->filename)->toBe('inscricoes.pdf');
    $notification = $admin->notifications()->firstOrFail()->data;
    expect(collect($notification['actions'])->pluck('url')->all())->toContain(route('admin.reports.exports.file', $export));
    $pdf = Storage::disk('local')->get($export->file_path);
    expect(preg_match_all('~/Type\s+/Page\b~', $pdf))->toBe(2);
    $other = User::factory()->create()->assignRole('Super Administrador');
    $this->actingAs($other)->get(route('admin.reports.exports.file', $export))->assertForbidden();
});

it('notifies the requester to contact a superadministrator when an export fails', function () {
    Queue::fake([GenerateReportExport::class]);
    Storage::fake('local');
    $user = User::factory()->create()->assignRole('Super Administrador');
    $family = Campista::create(['nome' => 'Silva']);
    $export = app(EnsureReportExportAction::class)->executeRegistration($user, 'pdf', ['family_name'], collect([$family]));
    $job = new GenerateReportExport($export->id);
    $job->failed(new RuntimeException('detalhe privado do servidor'));

    expect($export->refresh()->isFailed())->toBeTrue();
    $notification = $user->notifications()->firstOrFail()->data;
    expect($notification['body'])->toContain('superadministrador')->not->toContain('detalhe privado do servidor');
});

it('records a failure notice even when the queue is unavailable', function () {
    $user = User::factory()->create()->assignRole('Super Administrador');
    $family = Campista::create(['nome' => 'Silva']);
    Bus::shouldReceive('dispatch')->once()->withArgs(fn ($job) => $job instanceof GenerateReportExport)
        ->andThrow(new RuntimeException('Fila indisponível'));

    $export = app(EnsureReportExportAction::class)->executeRegistration($user, 'pdf', ['family_name'], collect([$family]));

    expect($export->isFailed())->toBeTrue()
        ->and($user->notifications()->firstOrFail()->data['body'])->toContain('superadministrador');
});

it('allows a profiled specialist to consult a report but blocks registration export', function () {
    $operator = User::factory()->create();
    $operator->assignRole('Enfermaria');
    $operator->givePermissionTo(Permission::findByName('export_campista'));
    $family = Campista::create(['nome' => 'Silva']);

    Livewire::actingAs($operator)->test(ViewCampista::class, ['record' => $family->id])
        ->assertActionHidden('exportarInscricao');
    Livewire::test(FamilyReports::class, ['report' => 'enfermagem'])
        ->assertActionHidden('generateReport');
    $this->get(route('admin.reports.preview', FamilyReportType::Health))->assertOk()
        ->assertDontSeeText('Imprimir / salvar PDF');
    expect(fn () => app(EnsureReportExportAction::class)->execute($operator, FamilyReportType::Health, ['include_health' => true]))
        ->toThrow(HttpException::class);
});

it('keeps sensitive sections out of standard documents and includes them independently on request', function () {
    Storage::fake('local');
    $admin = User::factory()->create();
    $admin->assignRole('Super Administrador');
    Campista::create([
        'nome' => 'Silva',
        'status' => StatusInscricao::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
        'form_data' => ['familiares' => [['nome' => 'Ana', 'toma_remedio' => true, 'remedio' => 'Medicamento exclusivo']]],
    ]);
    $service = app(EnsureReportExportAction::class);

    $this->actingAs($admin)->get(route('admin.reports.preview', FamilyReportType::Families))->assertOk()
        ->assertDontSeeText('Medicamento exclusivo')->assertDontSeeText('Pagamento:');

    $default = $service->execute($admin, FamilyReportType::Families, []);
    $health = $service->execute($admin, FamilyReportType::Families, ['include_health' => true]);
    $payments = $service->execute($admin, FamilyReportType::Families, ['include_payments' => true]);
    expect(Storage::disk('local')->get($default->file_path))->not->toContain('Medicamento exclusivo', 'Pagamento:')
        ->and(Storage::disk('local')->get($health->file_path))->toContain('Medicamento exclusivo')->not->toContain('Pagamento:')
        ->and(Storage::disk('local')->get($payments->file_path))->toContain('Pagamento: Pago', 'Pix')->not->toContain('Medicamento exclusivo');

    $this->get(route('admin.reports.exports.file', $health))->assertOk();
    $admin->syncRoles(['Enfermaria']);
    $this->actingAs($admin->fresh())->get(route('admin.reports.exports.file', $health))->assertForbidden();
});
