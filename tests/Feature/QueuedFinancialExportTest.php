<?php

use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource\Pages\ListLancamentos;
use App\Jobs\GenerateReportExport;
use App\Models\Lancamento;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\Reports\QueuedFinancialExport;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('makes the selected ledger entries available from the notification after processing the queue', function () {
    Queue::fake([GenerateReportExport::class]);
    Storage::fake('local');

    $user = User::factory()->create()->assignRole('Financeiro');
    $attributes = [
        'tipo' => TipoLacamento::Despesa,
        'status' => StatusLacamento::Pago,
        'forma_pagamento' => FormaPagamento::Pix,
        'valor' => -1234,
        'data' => today(),
    ];
    $selected = Lancamento::create($attributes + ['nome' => '=Saldo']);
    Lancamento::create($attributes + ['nome' => 'Lançamento não selecionado']);

    Livewire::actingAs($user)->test(ListLancamentos::class)->call('loadTable')
        ->selectTableRecords([$selected])
        ->callAction(TestAction::make('exportar')->table()->bulk())
        ->assertNoFileDownloaded();

    $export = ReportExport::sole();
    expect($export->isPendingOrProcessing())->toBeTrue()
        ->and($export->filters[QueuedFinancialExport::FILTER_KEY]['record_ids'])->toBe([$selected->id]);
    Storage::disk('local')->assertMissing($export->file_path);
    Queue::assertPushed(GenerateReportExport::class, fn ($job) => $job->reportExportId === $export->id);

    app()->call([new GenerateReportExport($export->id), 'handle']);

    $url = route('admin.reports.exports.file', $export);
    $notification = $user->notifications()->firstOrFail()->data;
    expect($export->refresh()->isReady())->toBeTrue()
        ->and(collect($notification['actions'])->pluck('url'))->toContain($url);

    $download = $this->get($url)->assertDownload('lancamentos.csv')
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($download->streamedContent())->toContain('Código', 'Descrição do lançamento', "'=Saldo", '-12,34')
        ->not->toContain('Lançamento não selecionado');

    $user->syncRoles(['Administrador']);
    $this->actingAs($user->fresh())->get($url)->assertForbidden();
});
