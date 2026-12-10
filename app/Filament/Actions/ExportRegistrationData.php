<?php

namespace App\Filament\Actions;

use App\Actions\Reports\EnsureReportExportAction;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\User;
use App\Support\RegistrationExports\RegistrationExportData;
use App\Support\Reports\ExportRequestNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExportRegistrationData
{
    public static function make(): BulkAction
    {
        return BulkAction::make('exportar')
            ->label('Exportar inscrições')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (BulkAction $action): bool => auth()->user()?->can('export', $action->getModel()) ?? false)
            ->modalHeading('Exportar inscrições')
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Gerar arquivo')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon(Heroicon::OutlinedDocumentPlus))
            ->schema(self::options(...))
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records, array $data, EnsureReportExportAction $exports) => self::queue($exports, $records, $data));
    }

    public static function forRecord(): Action
    {
        return Action::make('exportarInscricao')
            ->label('Exportar inscrição')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (Campista|EquipeTrabalho $record): bool => self::canExport($record))
            ->modalHeading('Exportar inscrição')
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Gerar arquivo')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon(Heroicon::OutlinedDocumentPlus))
            ->schema(self::options(...))
            ->action(fn (Campista|EquipeTrabalho $record, array $data, EnsureReportExportAction $exports) => self::queue($exports, collect([$record]), $data));
    }

    private static function options(): array
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->canExportRegistrations()) {
            return [];
        }

        $defaults = array_intersect($user->registration_export_columns ?? [], array_keys(RegistrationExportData::columns($user)));
        $defaults = $defaults ?: RegistrationExportData::defaults($user);
        $groups = [];
        foreach (RegistrationExportData::groups($user) as $label => $options) {
            $firstGroup = $groups === [];
            $groups[] = Section::make($label)
                ->compact()
                ->collapsible()
                ->collapsed(! $firstGroup)
                ->schema([
                    CheckboxList::make('columns.'.Str::slug($label, '_'))
                        ->label('Campos para exportar')
                        ->hiddenLabel()
                        ->options($options)
                        ->columns(['sm' => 2])
                        ->bulkToggleable()
                        ->default(array_values(array_intersect($defaults, array_keys($options))))
                        ->required(fn (Get $get): bool => $firstGroup && self::selectedKeys($get('columns') ?? []) === []),
                ]);
        }

        return [
            ToggleButtons::make('format')
                ->label('Formato do arquivo')
                ->options(['xlsx' => 'Planilha Excel', 'pdf' => 'Ficha em PDF'])
                ->icons(['xlsx' => 'heroicon-o-table-cells', 'pdf' => 'heroicon-o-document-text'])
                ->inline()
                ->default('xlsx')
                ->required(),
            ...$groups,
            Checkbox::make('save_defaults')->label('Usar estes campos como padrão nas próximas exportações'),
        ];
    }

    private static function canExport(Campista|EquipeTrabalho $record): bool
    {
        return auth()->user()?->can('export', $record::class) && auth()->user()->can('view', $record);
    }

    private static function queue(EnsureReportExportAction $exports, Collection $records, array $data): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->canExportRegistrations(), 403);
        abort_unless($records->isNotEmpty() && $records->every(self::canExport(...)), 403);

        $format = $data['format'] ?? null;
        $keys = self::selectedKeys($data['columns'] ?? []);
        if (! in_array($format, ['xlsx', 'pdf'], true) || $keys === []) {
            throw ValidationException::withMessages(['format' => 'Escolha um formato e pelo menos um campo para exportar.']);
        }

        $columns = RegistrationExportData::selectedColumns($user, $keys);
        $export = $exports->executeRegistration($user, $format, array_keys($columns), $records);

        if ($data['save_defaults'] ?? false) {
            $user->forceFill(['registration_export_columns' => array_keys($columns)])->saveQuietly();
        }

        ExportRequestNotification::send($export);
    }

    private static function selectedKeys(array $groups): array
    {
        $keys = array_merge(...array_values(array_filter($groups, is_array(...))));

        return array_values(array_filter($keys, is_string(...)));
    }
}
