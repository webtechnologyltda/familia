<?php

namespace App\Filament\Resources\RecebimentoCartaos;

use App\Filament\Resources\RecebimentoCartaos\Pages\ListRecebimentoCartaos;
use App\Filament\Resources\RecebimentoCartaos\Pages\ViewRecebimentoCartao;
use App\Filament\Resources\RecebimentoCartaos\Schemas\RecebimentoCartaoInfolist;
use App\Filament\Resources\RecebimentoCartaos\Tables\RecebimentoCartaosTable;
use App\Models\RecebimentoCartao;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RecebimentoCartaoResource extends Resource
{
    protected static ?string $model = RecebimentoCartao::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $modelLabel = 'recebimento de cartão';

    protected static ?string $pluralModelLabel = 'recebimentos de cartão';

    protected static ?string $slug = 'recebimentos-cartao';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return RecebimentoCartaoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RecebimentoCartaosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecebimentoCartaos::route('/'),
            'view' => ViewRecebimentoCartao::route('/{record}'),
        ];
    }
}
