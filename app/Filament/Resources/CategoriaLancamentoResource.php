<?php

namespace App\Filament\Resources;

use App\Enums\TipoLacamento;
use App\Filament\Forms\Components\IconPicker;
use App\Filament\Resources\CategoriaLancamentoResource\Pages;
use App\Models\CategoriaLancamento;
use App\Support\IconCatalog;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use App\Filament\Forms\Components\MoneyInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriaLancamentoResource extends Resource
{
    protected static ?string $model = CategoriaLancamento::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Categoria de Lançamento';

    protected static ?string $pluralModelLabel = 'Categorias de Lançamento';

    protected static ?string $navigationLabel = 'Categorias de Lançamento';

    protected static ?string $recordTitleAttribute = 'nome';

    #[\Override]
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'lg' => 2,
            ])
            ->components([
                Section::make('Identificação')
                    ->description('Como esta categoria aparece nos lançamentos.')
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                    ])
                    ->schema([
                        TextInput::make('nome')
                            ->label('Nome')
                            ->placeholder('Ex.: Inscrições')
                            ->required()
                            ->disabled(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false)
                            ->dehydrated(fn (?CategoriaLancamento $record): bool => ! ($record?->isSystemDefault() ?? false))
                            ->maxLength(255),

                        ToggleButtons::make('tipo')
                            ->label('Tipo')
                            ->options(TipoLacamento::class)
                            ->inline()
                            ->grouped()
                            ->disabled(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false)
                            ->dehydrated(fn (?CategoriaLancamento $record): bool => ! ($record?->isSystemDefault() ?? false))
                            ->required()
                            ->default(TipoLacamento::Receita),

                        MoneyInput::make('valor_padrao')
                            ->label('Valor padrão')
                            ->helperText('Use 0,00 para não preencher automaticamente o valor dos itens.')
                            ->centsBetween(0, 4294967295)->required()
                            ->disabled(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false)
                            ->dehydrated(fn (?CategoriaLancamento $record): bool => ! ($record?->isSystemDefault() ?? false))
                            ->default(0),

                        Toggle::make('ativo')
                            ->label('Categoria ativa')
                            ->helperText('Categorias inativas continuam no histórico, mas deixam de aparecer como opção principal.')
                            ->disabled(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false)
                            ->dehydrated(fn (?CategoriaLancamento $record): bool => ! ($record?->isSystemDefault() ?? false))
                            ->default(true),
                    ]),

                Section::make('Visual')
                    ->description('Cor e ícone usados na listagem e nos lançamentos.')
                    ->columnSpan([
                        'default' => 1,
                        'lg' => 1,
                    ])
                    ->schema([

                        View::make('filament.app.components.icon-preview')
                            ->viewData(fn (Get $get): array => [
                                'currentIcon' => $get('icone'),
                                'currentColor' => $get('cor'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                ColorPicker::make('cor')
                                    ->label('Cor')
                                    ->hex()
                                    ->regex('/^#[0-9a-f]{6}$/i')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->default('#f46b12'),

                                IconPicker::make('icone')
                                    ->in(fn (): array => array_keys(IconCatalog::all()))
                                    ->label('Ícone')
                                    ->live()
                                    ->required()
                                    ->default('heroicon-o-tag'),
                            ]),
                    ]),
            ]);
    }

    #[\Override]
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (\Illuminate\Database\Eloquent\Builder $query) => $query
                ->addSelect(['lancamentos_count' => \App\Models\Lancamento::query()
                    ->selectRaw('count(*)')
                    ->whereColumn('lancamentos.categoria_lancamento_id', 'categorias_lancamento.id')
                    ->orWhereExists(fn ($items) => $items->from('lancamento_items')
                        ->whereColumn('lancamento_items.lancamento_id', 'lancamentos.id')
                        ->whereColumn('lancamento_items.categoria_lancamento_id', 'categorias_lancamento.id'))]))
            ->defaultSort('nome')
            ->columns([
                ViewColumn::make('icone')
                    ->view('filament.tables.columns.category-icon')
                    ->label('Ícone'),

                TextColumn::make('nome')
                    ->label('Categoria')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->sortable(),

                TextColumn::make('valor_padrao')
                    ->label('Valor padrão')
                    ->money('BRL', divideBy: 100)
                    ->sortable(),

                TextColumn::make('lancamentos_count')
                    ->label('Lançamentos')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('ativo')
                    ->label('Ativa')
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(TipoLacamento::class),
                TernaryFilter::make('ativo')
                    ->label('Ativa')
                    ->placeholder('Todas')
                    ->trueLabel('Ativas')
                    ->falseLabel('Inativas'),
            ])
            ->actions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->checkIfRecordIsSelectableUsing(
                fn (CategoriaLancamento $record): bool => ! $record->isSystemDefault() && ! $record->lancamentos_count,
            )
            ->emptyStateHeading('Nenhuma categoria cadastrada')
            ->emptyStateDescription('Crie categorias para classificar receitas, despesas e doações do acampamento.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    #[\Override]
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategoriaLancamentos::route('/'),
            'create' => Pages\CreateCategoriaLancamento::route('/create'),
            'edit' => Pages\EditCategoriaLancamento::route('/{record}/edit'),
        ];
    }

}
