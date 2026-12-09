<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Enums\StatusInscricao;
use App\Filament\Resources\CampistaResource;
use App\Models\Campista;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCampistas extends ListRecords
{
    protected static string $resource = CampistaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->icon('heroicon-s-plus')
                ->label('Criar inscrição'),
        ];
    }

    public function getTabs(): array
    {
        $counts = Campista::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'Todas' => Tab::make()
                ->icon('heroicon-o-document-text')
                ->badge($counts->sum()),
            'Lista de espera' => Tab::make()->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusInscricao::Espera)),
            StatusInscricao::Pendente->name => Tab::make()
                ->icon(StatusInscricao::Pendente->getIcon())
                ->badge($counts->get(StatusInscricao::Pendente->value, 0))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusInscricao::Pendente)),
            StatusInscricao::Pago->name => Tab::make()
                ->icon(StatusInscricao::Pago->getIcon())
                ->badge($counts->get(StatusInscricao::Pago->value, 0))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusInscricao::Pago)),
            StatusInscricao::Cancelado->name => Tab::make()
                ->icon(StatusInscricao::Cancelado->getIcon())
                ->badge($counts->get(StatusInscricao::Cancelado->value, 0))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusInscricao::Cancelado)),
        ];
    }
}
