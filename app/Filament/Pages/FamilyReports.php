<?php

namespace App\Filament\Pages;

use App\Actions\Reports\EnsureReportExportAction;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\Tribo;
use App\Models\User;
use App\Support\RegistrationExports\RegistrationExportData;
use App\Support\Reports\ExportRequestNotification;
use App\Support\Reports\FamilyReportType;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Livewire\Attributes\Url;

class FamilyReports extends Page
{
    protected static ?string $title = 'Relatórios das famílias';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|\UnitEnum|null $navigationGroup = 'Relatórios';

    protected string $view = 'filament.pages.family-reports';

    #[Url]
    public string $report = 'fichas';

    #[Url(as: 'tribo_id')]
    public array $tribes = [];

    #[Url(as: 'presenca')]
    public string $attendance = '';

    public function mount(): void
    {
        if (! request()->has('report') && ! FamilyReportType::Families->canBeAccessedBy(auth()->user())) {
            $this->report = collect(FamilyReportType::cases())->first(fn ($type) => $type->canBeAccessedBy(auth()->user()))?->value ?? 'fichas';
        }

        $legacyTribe = request()->query('tribo_id');
        if (is_string($legacyTribe) && ctype_digit($legacyTribe)) {
            $this->tribes = [$legacyTribe];
        }
    }

    public function tribeFilter(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tribes')
                ->label('Tribo')
                ->placeholder('Todas as tribos')
                ->options(fn (): array => Tribo::orderBy('cor')->pluck('cor', 'id')->all())
                ->multiple()
                ->searchable()
                ->live(),
        ]);
    }

    public function attendanceFilter(Schema $schema): Schema
    {
        return $schema->components([
            ToggleButtons::make('attendance')
                ->label('Presença')
                ->markAsRequired(false)
                ->options([
                    '' => 'Todas as famílias',
                    '1' => 'Confirmada',
                    '0' => 'Pendente',
                ])
                ->icons([
                    '' => 'heroicon-o-user-group',
                    '1' => 'heroicon-o-check-circle',
                    '0' => 'heroicon-o-clock',
                ])
                ->colors([
                    '' => 'info',
                    '1' => 'success',
                    '0' => 'warning',
                ])
                ->required()
                ->inline()
                ->grouped()
                ->size('sm')
                ->live(),
        ]);
    }

    private function filters(FamilyReportType $type): array
    {
        if (! $type->acceptsFamilyFilters()) {
            return [];
        }

        return array_filter([
            'tribo_id' => $this->tribes,
            'presenca' => $this->attendance,
        ], fn ($value) => filled($value));
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && $user->can('page_family_reports')
            && collect(FamilyReportType::cases())->contains(fn ($type) => $type->canBeAccessedBy($user));
    }

    private function selectedType(): FamilyReportType
    {
        abort_unless(auth()->user()->can('page_family_reports'), 403);
        $type = FamilyReportType::tryFrom($this->report);
        abort_unless($type?->canBeAccessedBy(auth()->user()), 403);

        return $type;
    }

    public function generateReportAction(): Action
    {
        return Action::make('generateReport')
            ->label(fn (): string => $this->selectedType() === FamilyReportType::Families ? 'Exportar fichas em PDF' : 'Exportar relatório')
            ->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (): bool => $this->canExport($this->selectedType(), auth()->user()))
            ->modalHeading(fn (): string => $this->selectedType() === FamilyReportType::Families ? 'Exportar fichas de inscrição' : 'Exportar relatório')
            ->modalDescription('O arquivo será gerado em segundo plano. Acompanhe o resultado na caixa de notificações.')
            ->modalSubmitActionLabel('Solicitar exportação')
            ->schema(function (): array {
                $type = $this->selectedType();
                if ($type === FamilyReportType::Families) {
                    return [
                        Checkbox::make('include_health')->label('Incluir informações de saúde')->default(false)
                            ->visible(fn (): bool => auth()->user()->can('report_health')),
                        Checkbox::make('include_payments')->label('Incluir informações de pagamento')->default(false)
                            ->visible(fn (): bool => auth()->user()->can('viewAny', Lancamento::class)),
                    ];
                }
                if ($type === FamilyReportType::Health) {
                    return [Checkbox::make('include_health')->label('Incluir informações de saúde')->default(false)->accepted()];
                }

                return $type->requiresPaymentExportConsent()
                    ? [Checkbox::make('include_payments')->label('Incluir informações de pagamento')->default(false)->accepted()]
                    : [];
            })
            ->action(fn (array $data, EnsureReportExportAction $exporter) => $this->export($exporter, $data));
    }

    private function export(EnsureReportExportAction $action, array $data): void
    {
        $user = auth()->user();
        $type = $this->selectedType();
        abort_unless($this->canExport($type, $user), 403);

        $export = $type === FamilyReportType::Families
            ? $action->executeRegistration($user, 'pdf', $this->registrationColumns($user, $data), filters: $this->filters($type))
            : $action->execute($user, $type, $this->filters($type) + $data, background: true);

        ExportRequestNotification::send($export);
    }

    private function canExport(FamilyReportType $type, User $user): bool
    {
        return $type->canBeExportedBy($user)
            && ($type !== FamilyReportType::Families || $user->can('export', Campista::class));
    }

    private function registrationColumns(User $user, array $data): array
    {
        $groups = RegistrationExportData::groups($user);
        $sensitive = ($groups['Saúde'] ?? []) + ($groups['Pagamento'] ?? []);
        $publicKeys = array_keys(array_diff_key(RegistrationExportData::columns($user), $sensitive));
        $columns = array_intersect($user->registration_export_columns ?? [], $publicKeys)
            ?: RegistrationExportData::defaults($user);

        foreach (['include_health' => 'Saúde', 'include_payments' => 'Pagamento'] as $option => $group) {
            if (FamilyReportType::includes($data, $option)) {
                abort_unless(isset($groups[$group]), 403);
                $columns = [...$columns, ...array_keys($groups[$group])];
            }
        }

        return array_values($columns);
    }

    protected function getViewData(): array
    {
        $reports = [];
        foreach (FamilyReportType::cases() as $type) {
            if ($type->canBeAccessedBy(auth()->user())) {
                $reports[$type->value] = $type->label();
            }
        }

        $selected = $this->selectedType();

        return [
            'reports' => $reports,
            'selected' => $selected,
            'filters' => $this->filters($selected),
            'canPrintPreview' => $selected->canBeExportedBy(auth()->user())
                && ! in_array($selected, [FamilyReportType::Families, FamilyReportType::Health], true)
                && ! $selected->requiresPaymentExportConsent(),
        ];
    }
}
