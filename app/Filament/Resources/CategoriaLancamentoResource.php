<?php

namespace App\Filament\Resources;

use App\Enums\TipoLacamento;
use App\Filament\Forms\Components\IconPicker;
use App\Filament\Forms\Components\MoneyInput;
use App\Filament\Resources\CategoriaLancamentoResource\Pages;
use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use App\Support\Financeiro\BRL;
use App\Support\IconCatalog;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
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
use Illuminate\Database\Eloquent\Builder;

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
                            ->hidden(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false)
                            ->default(0),

                        TextEntry::make('tarifas_configuradas')
                            ->label('Valores por integrante')
                            ->state(fn (?CategoriaLancamento $record): array => self::configuredPrices($record))
                            ->listWithLineBreaks()
                            ->helperText('Definidos nas Configurações Gerais.')
                            ->visible(fn (?CategoriaLancamento $record): bool => $record?->isSystemDefault() ?? false),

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
                                    ->live(debounce: 100)
                                    ->extraInputAttributes(['x-on:input.debounce.200ms' => 'commitState()'])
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
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->addSelect(['lancamentos_count' => Lancamento::query()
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
                    ->state(fn (CategoriaLancamento $record): array|string => $record->isSystemDefault()
                        ? self::configuredPrices($record)
                        : 'R$ '.BRL::format($record->valor_padrao))
                    ->listWithLineBreaks()
                    ->sortable(query: self::sortByDefaultPrice(...)),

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
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->checkIfRecordIsSelectableUsing(
                fn (CategoriaLancamento $record): bool => ! $record->isSystemDefault()
                    && (auth()->user()?->isSuperAdmin() || ! $record->lancamentos_count),
            )
            ->emptyStateHeading('Nenhuma categoria cadastrada')
            ->emptyStateDescription('Crie categorias para classificar receitas, despesas e doações do acampamento.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    /** @return list<string> */
    private static function configuredPrices(?CategoriaLancamento $category): array
    {
        $settings = app(GeneralSettings::class);
        $childMaxAge = $settings->idade_maxima_valor_infantil;

        return match ($category?->system_key) {
            CategoriaLancamento::SYSTEM_CATEGORY_INSCRICAO => [
                "Até {$childMaxAge} anos · R$ ".BRL::format($settings->valor_acampamento_infantil),
                'A partir de '.($childMaxAge + 1).' anos · R$ '.BRL::format($settings->valor_acampamento),
            ],
            CategoriaLancamento::SYSTEM_CATEGORY_CONTRIBUICAO_EQUIPE_TRABALHO => [
                'Equipe interna · R$ '.BRL::format($settings->valor_equipe_interna),
                'Equipe externa · R$ '.BRL::format($settings->valor_equipe_externa),
            ],
            default => [],
        };
    }

    private static function sortByDefaultPrice(Builder $query, string $direction): Builder
    {
        $settings = app(GeneralSettings::class);
        $order = $direction === 'desc' ? 'desc' : 'asc';

        // Categories with two rates sort by the lowest displayed rate.
        return $query->orderByRaw("case system_key when ? then ? when ? then ? else valor_padrao end {$order}", [
            CategoriaLancamento::SYSTEM_CATEGORY_INSCRICAO,
            min($settings->valor_acampamento_infantil, $settings->valor_acampamento),
            CategoriaLancamento::SYSTEM_CATEGORY_CONTRIBUICAO_EQUIPE_TRABALHO,
            min($settings->valor_equipe_interna, $settings->valor_equipe_externa),
        ]);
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
