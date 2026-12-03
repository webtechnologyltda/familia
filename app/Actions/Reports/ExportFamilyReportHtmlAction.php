<?php

namespace App\Actions\Reports;

use App\Models\Campista;
use App\Models\User;
use App\Models\Tribo;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\CashFlowQuery;
use App\Support\Reports\FamilyReportType;
use Illuminate\Support\Facades\Validator;

class ExportFamilyReportHtmlAction
{
    public function dataFor(FamilyReportType $type, User $user, array $filters = []): array
    {
        abort_unless($type->canBeAccessedBy($user), 403);

        if (! $type->acceptsFamilyFilters()) {
            return [
                'report' => $type->value,
                'families' => collect(),
                'totals' => app(CashFlowQuery::class)->totals(),
                'filterLabels' => [],
                'returnFilters' => [],
            ];
        }

        if (isset($filters['tribo_id'])) {
            $filters['tribo_id'] = (array) $filters['tribo_id'];
        }

        $filters = Validator::make($filters, [
            'tribo_id' => ['nullable', 'array', 'list'],
            'tribo_id.*' => ['required', 'integer', 'min:1'],
            'presenca' => ['nullable', 'boolean'],
        ])->validate();
        $families = Campista::with('tribo')->orderBy('nome');
        $labels = [];
        if (! empty($filters['tribo_id'])) {
            $families->whereIn('tribo_id', $filters['tribo_id']);
            $names = Tribo::whereKey($filters['tribo_id'])->orderBy('cor')->pluck('cor');
            $labels[] = (count($filters['tribo_id']) === 1 ? 'Tribo: ' : 'Tribos: ').($names->implode(', ') ?: 'indisponível');
        }
        if (isset($filters['presenca'])) {
            $families->where('presenca', $filters['presenca']);
            $labels[] = $filters['presenca'] ? 'Presença confirmada' : 'Presença pendente';
        }

        return [
            'report' => $type->value,
            'families' => $families->get(),
            'capacity' => app(GeneralSettings::class)->qtd_max_vagas,
            'filterLabels' => $labels,
            'returnFilters' => $filters,
        ];
    }

    public function output(FamilyReportType $type, array $filters, User $user): string
    {
        return view('reports.print', ['title' => $type->label()] + $this->dataFor($type, $user, $filters))->render();
    }

    public function filenameFor(FamilyReportType $type, array $filters): string
    {
        return 'familias-'.$type->value.'.html';
    }
}
