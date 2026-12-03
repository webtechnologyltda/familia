<?php

namespace App\Filament\Widgets;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use App\Support\Campistas\MemberHealth;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\LazyCollection;

class FamilyHealthTable extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && $user->can('view_any_campista') && $user->can('report_health');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Saúde dos campistas')
            ->description('Integrantes com medicamentos ou cuidados informados nas inscrições pagas e pendentes.')
            ->queryStringIdentifier('enfermagem')
            ->paginated([10, 25, 50])
            ->records(function (int $page, int $recordsPerPage): Paginator {
                $rows = $this->healthRows()->skip(($page - 1) * $recordsPerPage)->take($recordsPerPage + 1)->collect();

                return new Paginator($rows, $recordsPerPage, $page, ['pageName' => $this->getTablePaginationPageName()]);
            })
            ->columns([
                TextColumn::make('name')->label('Integrante')->wrap(),
                TextColumn::make('family')->label('Família')->wrap(),
                TextColumn::make('medication')->label('Medicamentos e horários')->placeholder('—')->wrap(),
                TextColumn::make('controlled')->label('Uso controlado')->wrap(),
                TextColumn::make('recommendation')->label('Recomendação ou cuidado especial')->placeholder('—')->wrap(),
            ])
            ->emptyStateHeading('Nenhum cuidado de saúde informado');
    }

    private function healthRows(): LazyCollection
    {
        return Campista::query()->whereIn('status', [StatusInscricao::Pago, StatusInscricao::Pendente])
            ->select(['id', 'nome', 'form_data'])->lazyById()
            ->flatMap(function (Campista $family): array {
                $rows = [];
                foreach (($family->form_data['familiares'] ?? []) as $key => $member) {
                    $details = is_array($member) ? MemberHealth::details($member) : null;
                    if ($details !== null) {
                        $rows[$family->id.'-'.$key] = [
                            'name' => $member['nome'] ?? 'Nome não informado',
                            'family' => $family->nome,
                            ...$details,
                        ];
                    }
                }

                return $rows;
            });
    }
}
