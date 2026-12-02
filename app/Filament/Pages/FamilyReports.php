<?php

namespace App\Filament\Pages;

use App\Actions\Reports\EnsureReportExportAction;
use App\Actions\Reports\ExportFamilyReportHtmlAction;
use App\Models\Campista;
use App\Support\Reports\FamilyReportType;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class FamilyReports extends Page
{
    protected static ?string $title = 'Relatórios das famílias';

    protected static string|\UnitEnum|null $navigationGroup = 'Relatórios';

    protected string $view = 'filament.pages.family-reports';

    #[Url]
    public string $report = 'fichas';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('export', Campista::class) ?? false;
    }

    private function selectedType(): FamilyReportType
    {
        $type = FamilyReportType::tryFrom($this->report);
        abort_unless($type?->canBeAccessedBy(auth()->user()), 403);

        return $type;
    }

    public function export(EnsureReportExportAction $action): void
    {
        $export = $action->execute(auth()->user(), $this->selectedType(), []);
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

        return ['reports' => $reports] + app(ExportFamilyReportHtmlAction::class)->dataFor($this->selectedType(), auth()->user());
    }
}
