<?php

namespace App\Filament;

use App\Enums\StatusInscricao;
use App\Filament\Resources\CampistaResource;
use App\Filament\Widgets\FamilyHealthTable;
use App\Filament\Widgets\FamilyRegistrationChart;
use App\Filament\Widgets\InscriptionsByCityChart;
use App\Filament\Widgets\VlvFormDataChart;
use App\Models\Campista;
use App\Settings\GeneralSettings;
use App\Support\Dashboard\FamilyDashboardData;
use Filament\Pages\Dashboard as FilamentDashboard;
use Illuminate\Contracts\View\View;

class Dashboard extends FilamentDashboard
{
    protected static ?string $title = 'Início';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected string $view = 'filament.pages.camp-dashboard';

    public function getHeader(): ?View
    {
        return view('filament.components.topbar-greeting', ['dashboard' => true]);
    }

    public function getWidgets(): array
    {
        $widgets = [VlvFormDataChart::class, InscriptionsByCityChart::class];

        foreach (array_keys(FamilyRegistrationChart::HEADINGS) as $metric) {
            if ($metric === 'checkins' && ! auth()->user()?->can('widget_family_checkins')) {
                continue;
            }
            $widgets[] = FamilyRegistrationChart::make(['metric' => $metric]);
        }

        $widgets[] = FamilyHealthTable::class;

        return $widgets;
    }

    protected function getViewData(): array
    {
        if (! CampistaResource::canViewAny() || ! auth()->user()?->can('widget_family_registration_summary')) {
            return ['showRegistrations' => false];
        }

        $counts = Campista::query()->select('status as category')
            ->selectRaw('count(*) as quantity')->groupBy('status')->pluck('quantity', 'category');
        $statuses = [];
        foreach ([
            [StatusInscricao::Pago, 'Pagas', 'check-circle', '#32795e'],
            [StatusInscricao::Pendente, 'Pendentes', 'clock', '#da8748'],
            [StatusInscricao::Espera, 'Lista de espera', 'queue-list', '#8093b8'],
            [StatusInscricao::Cancelado, 'Canceladas', 'x-circle', '#b96965'],
        ] as [$status, $label, $icon, $color]) {
            $count = (int) $counts->get($status->value, 0);
            $statuses[] = compact('label', 'icon', 'color', 'count');
        }

        return [
            'showRegistrations' => true,
            'total' => $counts->sum(),
            'statuses' => $statuses,
            'population' => app(FamilyDashboardData::class)->population(),
            'childPricingAgeLimit' => app(GeneralSettings::class)->idade_maxima_valor_infantil,
        ];
    }
}
