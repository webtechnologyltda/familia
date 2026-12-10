<?php

namespace App\Actions\Reports;

use App\Enums\ReportExportStatus;
use App\Jobs\GenerateReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Support\RegistrationExports\QueuedRegistrationExport;
use App\Support\Reports\FamilyReportType;
use App\Support\Reports\QueuedFinancialExport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

class EnsureReportExportAction
{
    public function __construct(private readonly ExportFamilyReportHtmlAction $reportHtml) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function execute(User $user, FamilyReportType $type, array $filters, bool $background = false): ReportExport
    {
        abort_unless($type->exportOptionsAreAllowed($user, $filters), 403);
        abort_if(isset($filters[QueuedRegistrationExport::FILTER_KEY]) || isset($filters[QueuedFinancialExport::FILTER_KEY]), 403);

        if ($type === FamilyReportType::Families) {
            $filters['include_health'] = FamilyReportType::includes($filters, 'include_health');
            $filters['include_payments'] = FamilyReportType::includes($filters, 'include_payments');
        }

        $filters = $this->normalizedFilters($filters, $type);

        return $this->enqueue($user, $type, $filters, $this->reportHtml->filenameFor($type, $filters), $background);
    }

    public function executeRegistration(User $user, string $format, array $columns, ?Collection $records = null, array $filters = []): ReportExport
    {
        $filters = QueuedRegistrationExport::filters($user, $format, $columns, $records, $filters);
        $name = $records?->count() === 1 ? 'inscricao-'.$records->first()->getKey() : 'inscricoes';

        return $this->enqueue($user, FamilyReportType::Families, $filters, $name.'.'.$format, background: true, fresh: true);
    }

    public function executeFinancial(User $user, Collection $records): ReportExport
    {
        return $this->enqueue(
            $user,
            FamilyReportType::Closure,
            QueuedFinancialExport::filters($user, $records),
            'lancamentos.csv',
            background: true,
            fresh: true,
        );
    }

    private function enqueue(User $user, FamilyReportType $type, array $filters, string $filename, bool $background, bool $fresh = false): ReportExport
    {
        $filtersHash = $this->filtersHash($fresh ? $filters + ['_request' => (string) Str::uuid()] : $filters);
        $export = ReportExport::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'report_type' => $type->value,
                'filters_hash' => $filtersHash,
            ],
            [
                'status' => ReportExportStatus::Pending,
                'filters' => $filters,
                'disk' => 'local',
                'filename' => $filename,
                'progress_current' => 0,
                'progress_total' => 100,
                'progress_message' => 'Na fila para geração.',
                'expires_at' => now()->addDays(2),
            ],
        );

        $shouldDispatch = $export->wasRecentlyCreated;

        if ($export->file_path === null) {
            $export->file_path = $this->filePathFor($export, $type);
            $export->save();
        }

        if ($this->needsRegeneration($export)) {
            $export->forceFill([
                'status' => ReportExportStatus::Pending,
                'error_message' => null,
                'progress_current' => 0,
                'progress_total' => 100,
                'progress_message' => 'Na fila para geração.',
                'started_at' => null,
                'finished_at' => null,
                'expires_at' => now()->addDays(2),
            ])->save();

            $shouldDispatch = true;
        }

        if ($shouldDispatch) {
            $job = (new GenerateReportExport($export->id))
                ->onConnection($this->queueConnection($background))
                ->onQueue((string) config('reports.exports.queue', 'default'))
                ->afterCommit();

            try {
                Bus::dispatch($job);
            } catch (Throwable $exception) {
                if (! $background) {
                    throw $exception;
                }

                $job->failed($exception);
            }
        }

        return $export->refresh();
    }

    private function queueConnection(bool $background): string
    {
        $connection = (string) (config('reports.exports.queue_connection') ?: config('queue.default'));
        if ($background && in_array(config('queue.connections.'.$connection.'.driver'), ['sync', 'null'], true)) {
            return 'database';
        }

        return $connection;
    }

    private function needsRegeneration(ReportExport $export): bool
    {
        if ($export->isFailed()) {
            return true;
        }

        if (
            $export->status === ReportExportStatus::Processing
            && $export->updated_at->lt(now()->subMinutes((int) config('reports.exports.stale_processing_minutes', 20)))
        ) {
            $export->forceFill([
                'status' => ReportExportStatus::Failed,
                'error_message' => 'A geração ficou sem atualização por muito tempo. Tente gerar novamente ou reduza os filtros.',
                'progress_message' => 'Falhou: geração sem atualização recente.',
                'finished_at' => now(),
            ])->save();

            return false;
        }

        if ($export->status === ReportExportStatus::Pending && $export->updated_at->lt(now()->subMinutes(15))) {
            return true;
        }

        if (! $export->isReady()) {
            return false;
        }

        if ($export->expires_at !== null && $export->expires_at->isPast()) {
            return true;
        }

        return $export->file_path === null
            || ! Storage::disk($export->disk)->exists($export->file_path);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function normalizedFilters(array $filters, FamilyReportType $type): array
    {
        $query = $filters;
        $query['_template_version'] = $this->templateVersionFor($type);

        if (in_array($type, [FamilyReportType::Families, FamilyReportType::Health], true)) {
            $query['_age_date'] = today()->toDateString();
        }

        foreach (['status', 'payment_status', 'tribo_id'] as $key) {
            if (isset($query[$key]) && is_array($query[$key])) {
                sort($query[$key]);
            }
        }

        ksort($query);

        return $query;
    }

    private function templateVersionFor(FamilyReportType $type): string
    {
        $versions = config('reports.exports.template_versions', []);

        $default = in_array($type, [FamilyReportType::Payments, FamilyReportType::Debts], true) ? '4' : '3';

        return (string) ($versions[$type->value] ?? $default);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filtersHash(array $filters): string
    {
        try {
            return hash('sha256', json_encode($filters, JSON_THROW_ON_ERROR));
        } catch (JsonException) {
            return hash('sha256', serialize($filters));
        }
    }

    private function filePathFor(ReportExport $export, FamilyReportType $type): string
    {
        return 'report-exports/user-'.$export->user_id.'/'.$export->id.'-'.$type->value.'.'.pathinfo($export->filename, PATHINFO_EXTENSION);
    }
}
