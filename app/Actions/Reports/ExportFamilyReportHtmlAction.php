<?php

namespace App\Actions\Reports;

use App\Models\Campista;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\CashFlowQuery;
use App\Support\Reports\FamilyReportType;

class ExportFamilyReportHtmlAction
{
    public function dataFor(FamilyReportType $type, User $user): array
    {
        abort_unless($type->canBeAccessedBy($user), 403);

        return [
            'report' => $type->value,
            'families' => Campista::with('tribo')->orderBy('nome')->get(),
            'capacity' => app(GeneralSettings::class)->qtd_max_vagas,
            'totals' => in_array($type, [FamilyReportType::Closure, FamilyReportType::Accountability], true)
                ? app(CashFlowQuery::class)->totals() : null,
        ];
    }

    public function output(FamilyReportType $type, array $filters, User $user): string
    {
        return view('reports.print', ['title' => $type->label()] + $this->dataFor($type, $user))->render();
    }

    public function filenameFor(FamilyReportType $type, array $filters): string
    {
        return 'familias-'.$type->value.'.html';
    }
}
