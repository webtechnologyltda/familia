<?php

namespace App\Filament\Resources\CampistaResource\Pages;

use App\Enums\RoleEnum;
use App\Filament\Actions\DeleteRegistrationAction;
use App\Filament\Actions\ExportRegistrationData;
use App\Filament\Actions\ReplaceFamilyPhoto;
use App\Filament\Resources\CampistaResource;
use App\Filament\Resources\LancamentoResource;
use App\Models\Campista;
use App\Support\Campistas\FamilyAddressMap;
use App\Support\Campistas\FamilyLedgerEntries;
use App\Support\Financeiro\RegistrationPricing;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewCampista extends ViewRecord
{
    protected static string $resource = CampistaResource::class;

    public function getTitle(): string
    {
        return 'Ficha de inscrição';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Editar inscrição')->icon('heroicon-o-pencil-square'),
            Action::make('createFamilyLedgerEntry')
                ->label('Criar lançamento')
                ->icon('heroicon-o-banknotes')
                ->authorize(fn (): bool => LancamentoResource::canCreate())
                ->url(fn (Campista $record): string => LancamentoResource::getUrl('create', ['inscricao' => $record->getKey()])),
            ExportRegistrationData::forRecord(),
            DeleteRegistrationAction::make(),
        ];
    }

    public function replaceFamilyPhotoAction(): Action
    {
        return ReplaceFamilyPhoto::make();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            View::make('filament.campistas.family-profile')
                ->viewData(fn (Campista $record) => [
                    'family' => $record,
                    'ledgerEntries' => FamilyLedgerEntries::visibleTo(auth()->user(), $record),
                    'memberRates' => $this->memberRates($record),
                    'addressMapUrl' => FamilyAddressMap::embedUrl($record->form_data ?? []),
                ]),
        ]);
    }

    /** @return array<array-key, array{child: bool, amount: int}>|null */
    private function memberRates(Campista $record): ?array
    {
        if (! auth()->user()?->hasRole([
            RoleEnum::Administrador->getLabel(),
            RoleEnum::Financeiro->getLabel(),
            RoleEnum::SuperAdministrador->getLabel(),
        ], 'web')) {
            return null;
        }

        $members = array_filter((array) ($record->form_data['familiares'] ?? []), is_array(...));

        return array_map(app(RegistrationPricing::class)->familyMemberRate(...), $members);
    }
}
