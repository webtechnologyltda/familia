<?php

use App\Enums\ReportExportStatus;
use App\Filament\Pages\FamilyReports;
use App\Jobs\GenerateReportExport;
use App\Models\Campista;
use App\Models\ReportExport;
use App\Models\Tribo;
use App\Models\User;
use App\Support\Reports\FamilyReportType;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('queues a PDF from the reports page and applies tribe and attendance filters in the job', function () {
    Bus::fake([GenerateReportExport::class]);
    Storage::fake('local');
    $user = User::factory()->create()->assignRole('Super Administrador');
    $user->forceFill(['registration_export_columns' => ['family_name', 'member_name', 'recommendation']])->saveQuietly();

    $tribe = Tribo::create(['cor' => 'Verde']);
    $anotherTribe = Tribo::create(['cor' => 'Amarela']);
    Campista::create(['nome' => 'Silva', 'tribo_id' => $tribe->id, 'presenca' => false]);
    Campista::create(['nome' => 'Souza', 'tribo_id' => $tribe->id, 'presenca' => true]);
    Campista::create(['nome' => 'Oliveira', 'tribo_id' => $anotherTribe->id, 'presenca' => false]);

    Livewire::actingAs($user)->test(FamilyReports::class, ['report' => 'fichas'])
        ->set('tribes', [(string) $tribe->id])
        ->set('attendance', '0')
        ->callAction('generateReport')
        ->assertHasNoActionErrors()
        ->assertNotified('Exportação em processamento')
        ->assertNoFileDownloaded();

    $export = ReportExport::sole();
    expect($export->report_type)->toBe(FamilyReportType::Families)
        ->and($export->status)->toBe(ReportExportStatus::Pending)
        ->and($export->filename)->toEndWith('.pdf')
        ->and(data_get($export->filters, '_registration_export.columns'))->toBe(['family_name', 'member_name']);
    Storage::disk('local')->assertMissing($export->file_path);
    Bus::assertDispatched(GenerateReportExport::class, fn (GenerateReportExport $job) => $job->reportExportId === $export->id);

    app()->call([new GenerateReportExport($export->id), 'handle']);

    $export->refresh();
    $pdf = Storage::disk('local')->get($export->file_path);
    expect($export->status)->toBe(ReportExportStatus::Ready)
        ->and($pdf)->toStartWith('%PDF-')
        ->and(preg_match_all('~/Type\s+/Page\b~', $pdf))->toBe(1);
    $notification = $user->notifications()->sole()->data;
    expect($notification['title'])->toBe('Exportação concluída')
        ->and(data_get($notification, 'actions.0.url'))->toBe(route('admin.reports.exports.file', $export));
});

it('queues normal report exports even when the default queue executes synchronously', function () {
    Bus::fake([GenerateReportExport::class]);
    config(['queue.default' => 'sync', 'reports.exports.queue_connection' => 'sync']);
    $user = User::factory()->create()->assignRole('Super Administrador');

    Livewire::actingAs($user)->test(FamilyReports::class, ['report' => FamilyReportType::Capacity->value])
        ->callAction('generateReport')
        ->assertHasNoActionErrors()
        ->assertNoFileDownloaded();

    $export = ReportExport::sole();
    expect($export->status)->toBe(ReportExportStatus::Pending)
        ->and($export->filename)->toEndWith('.html');
    Bus::assertDispatched(GenerateReportExport::class, fn (GenerateReportExport $job) => $job->reportExportId === $export->id
        && $job->connection === 'database');
});
