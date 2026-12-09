<?php

namespace App\Filament\Pages;

use App\Actions\Reports\EnsureReportExportAction;
use App\Models\Tribo;
use App\Support\Reports\FamilyReportType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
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

    public function export(EnsureReportExportAction $action): void
    {
        $type = $this->selectedType();
        $export = $action->execute(auth()->user(), $type, $this->filters($type));
        if ($export->isReady()) {
            $this->redirectRoute('admin.reports.exports.file', ['reportExport' => $export]);

            return;
        }
        Notification::make()->title('Relatório na fila')->body('Você receberá uma notificação quando o arquivo estiver pronto.')->send();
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
        ];
    }
}
