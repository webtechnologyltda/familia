<?php

namespace App\Actions\Reports;

use App\Models\Campista;
use App\Models\Lancamento;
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
            'include_health' => ['sometimes', 'boolean'],
            'include_payments' => ['sometimes', 'boolean'],
        ])->validate();
        $includeHealth = $type === FamilyReportType::Families && FamilyReportType::includes($filters, 'include_health');
        $includePayments = $type === FamilyReportType::Families && FamilyReportType::includes($filters, 'include_payments');
        abort_if($includeHealth && ! $user->can('report_health'), 403);
        abort_if($includePayments && ! $user->can('viewAny', Lancamento::class), 403);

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

        $families = $families->get();
        $charges = ($includePayments || $type->requiresPaymentExportConsent())
            ? Lancamento::query()->with('payments')
                ->where('registration_type', (new Campista)->getMorphClass())
                ->whereIn('registration_id', $families->modelKeys())
                ->get()->keyBy('registration_id')
            : collect();

        return [
            'report' => $type->value,
            'families' => $families,
            'charges' => $charges,
            'capacity' => app(GeneralSettings::class)->qtd_max_vagas,
            'filterLabels' => $labels,
            'returnFilters' => array_intersect_key($filters, array_flip(['tribo_id', 'presenca'])),
            'includeHealth' => $includeHealth,
            'includePayments' => $includePayments,
        ];
    }

    public function output(FamilyReportType $type, array $filters, User $user, ?bool $canPrint = null, bool $linkPhones = false): string
    {
        $canPrint ??= $type->canBeExportedBy($user) && $type !== FamilyReportType::Health && ! $type->requiresPaymentExportConsent();

        return view('reports.print', ['title' => $type->label(), 'canPrint' => $canPrint, 'linkPhones' => $linkPhones] + $this->dataFor($type, $user, $filters))->render();
    }

    public function filenameFor(FamilyReportType $type, array $filters): string
    {
        return 'familias-'.$type->value.'.html';
    }
}
