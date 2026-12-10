<?php

namespace App\Support\RegistrationExports;

use App\Actions\Reports\ExportFamilyReportHtmlAction;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\ReportExport;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Reports\FamilyReportType;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class QueuedRegistrationExport
{
    public const string FILTER_KEY = '_registration_export';

    public static function filters(User $user, string $format, array $columns, ?Collection $records, array $filters): array
    {
        if (! in_array($format, ['pdf', 'xlsx'], true) || $columns === []) {
            throw ValidationException::withMessages(['format' => 'Escolha um formato e pelo menos um campo para exportar.']);
        }

        abort_unless($user->canExportRegistrations(), 403);
        $columns = array_keys(RegistrationExportData::selectedColumns($user, $columns));
        $model = Campista::class;

        if ($records === null) {
            self::authorizeReport($user);
            self::authorizeModel($user, $model);
        } else {
            abort_unless($records->isNotEmpty(), 403);
            $model = $records->first() instanceof Campista ? Campista::class : EquipeTrabalho::class;
            abort_unless($records->every(fn ($record): bool => $record instanceof $model), 403);
            self::authorizeRecords($user, $model, $records);
        }

        return Arr::only($filters, ['tribo_id', 'presenca']) + [
            self::FILTER_KEY => [
                'model' => $model === Campista::class ? 'familia' : 'equipe',
                'format' => $format,
                'columns' => $columns,
                'record_ids' => $records?->map(fn ($record): int => (int) $record->getKey())->unique()->values()->all(),
            ],
        ];
    }

    public static function render(ReportExport $export, User $user, ExportFamilyReportHtmlAction $reports): string
    {
        $filters = $export->filters;
        $request = $filters[self::FILTER_KEY];
        [$model, $columns] = self::authorizeRequest($user, $request);

        $records = $request['record_ids'] === null
            ? $reports->dataFor(FamilyReportType::Families, $user, Arr::only($filters, ['tribo_id', 'presenca']))['families']
            : self::findRecords($model, $request['record_ids']);
        if ($records->isEmpty()) {
            throw new RuntimeException('Nenhuma inscrição encontrada para a exportação.');
        }

        self::authorizeRecords($user, $model, $records);
        $projected = RegistrationExportData::records($user, $records, $columns);
        $contents = match ($request['format']) {
            'pdf' => RegistrationPdf::render($columns, $projected),
            'xlsx' => RegistrationWorkbook::render($columns, RegistrationExportData::rows($projected)),
        };

        if ($request['record_ids'] === null) {
            $filters[self::FILTER_KEY]['exported_ids'] = $records->modelKeys();
            $export->filters = $filters;
        }

        return $contents;
    }

    public static function authorizeDownload(User $user, array $filters): void
    {
        $request = $filters[self::FILTER_KEY];
        [$model] = self::authorizeRequest($user, $request);
        $ids = $request['record_ids'] ?? $request['exported_ids'] ?? null;
        abort_unless(is_array($ids) && $ids !== [], 403);
        self::authorizeRecords($user, $model, self::findRecords($model, $ids));
    }

    private static function authorizeRequest(User $user, array $request): array
    {
        abort_unless($user->canExportRegistrations(), 403);
        $model = match ($request['model']) {
            'familia' => Campista::class,
            'equipe' => EquipeTrabalho::class,
        };

        if ($request['record_ids'] === null) {
            self::authorizeReport($user);
        }

        self::authorizeModel($user, $model);

        return [$model, RegistrationExportData::selectedColumns($user, $request['columns'])];
    }

    private static function authorizeReport(User $user): void
    {
        abort_unless($user->can('page_family_reports') && FamilyReportType::Families->canBeExportedBy($user), 403);
    }

    private static function authorizeModel(User $user, string $model): void
    {
        abort_unless($user->can('export', $model), 403);
        abort_if($model === EquipeTrabalho::class && ! app(GeneralSettings::class)->equipe_trabalho_habilitada, 403);
    }

    private static function authorizeRecords(User $user, string $model, Collection $records): void
    {
        self::authorizeModel($user, $model);
        abort_unless($records->every(fn (Campista|EquipeTrabalho $record): bool => $user->can('view', $record)), 403);
    }

    private static function findRecords(string $model, array $ids): ModelCollection
    {
        $records = $model::query()->whereIntegerInRaw('id', $ids)->get()->keyBy('id');
        abort_unless($records->count() === count($ids), 403);

        return new ModelCollection(array_map(fn (int $id) => $records->get($id), $ids));
    }
}
