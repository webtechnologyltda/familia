<?php

namespace App\Filament\Resources;

use App\Filament\Dashboard;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use STS\FilamentImpersonate\Actions\Impersonate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Administrativo';

    protected static ?string $navigationLabel = 'Usuários';

    protected static ?string $label = 'Usuário';

    protected static ?string $pluralLabel = 'Usuários';

    protected static ?string $slug = 'users';

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Grid::make(['default' => 1, 'lg' => 5])
                    ->columnSpanFull()
                    ->schema([
                        Section::make('Dados da conta')
                            ->compact()
                            ->columnSpan(['lg' => fn (string $operation): int => $operation === 'edit' ? 3 : 5])
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome')
                                    ->required()
                                    ->rules(['max:255', 'string']),
                                TextInput::make('email')
                                    ->label('E-mail')
                                    ->required()
                                    ->email()
                                    ->unique('users', 'email', fn (?Model $record) => $record),
                                TextInput::make('password')
                                    ->label('Senha')
                                    ->password()
                                    ->visibleOn('create')
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->rule('confirmed'),
                                TextInput::make('password_confirmation')
                                    ->label('Confirmar senha')
                                    ->password()
                                    ->visibleOn('create')
                                    ->required(fn (string $operation): bool => $operation === 'create'),
                            ]),
                        Section::make('Informações da conta')
                            ->compact()
                            ->gridContainer()
                            ->visibleOn('edit')
                            ->columnSpan(['lg' => 2])
                            ->schema([
                                Flex::make([
                                    ImageEntry::make('profile_photo')
                                        ->label('Foto de perfil')
                                        ->hiddenLabel()
                                        ->state(fn (User $record): string => Filament::getUserAvatarUrl($record))
                                        ->alt(fn (User $record): string => 'Avatar de '.$record->name)
                                        ->circular()
                                        ->imageSize(64)
                                        ->grow(false),
                                    Grid::make(['default' => 1, '@md' => 2])
                                        ->dense()
                                        ->schema([
                                            TextEntry::make('created_at')
                                                ->label('Criado em')
                                                ->dateTime('d/m/Y H:i:s', timezone: config('app.timezone'))
                                                ->placeholder('Não informado'),
                                            TextEntry::make('updated_at')
                                                ->label('Última atualização')
                                                ->dateTime('d/m/Y H:i:s', timezone: config('app.timezone'))
                                                ->placeholder('Não informado'),
                                        ]),
                                ])->verticalAlignment(VerticalAlignment::Center),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar_url')
                    ->label('Foto')
                    ->state(fn (User $record): string => Filament::getUserAvatarUrl($record))
                    ->alt(fn (User $record): string => 'Avatar de '.$record->name)
                    ->circular()
                    ->imageSize(36),
                Tables\Columns\TextColumn::make('name')
                    ->toggleable()
                    ->searchable()
                    ->sortable()
                    ->label('Nome'),
                Tables\Columns\TextColumn::make('email')
                    ->toggleable()
                    ->searchable()
                    ->label('E-mail'),
                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Perfis')
                    ->limitList(2)
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('Perfil')
                    ->label('Perfis')
                    ->multiple()
                    ->relationship('roles', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('created_at')
                    ->label('Criado em')
                    ->form([
                        DatePicker::make('created_from')->label('Criado desde'),
                        DatePicker::make('created_until')->label('Criado até')->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                EditAction::make(),
                Impersonate::make()
                    ->label('Acessar como usuário')
                    ->requiresConfirmation()
                    ->redirectTo(fn (): string => Dashboard::getUrl(panel: 'admin'))
                    ->backTo(fn (): string => self::getUrl('index', panel: 'admin')),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                CreateAction::make(),
            ])
            ->deferLoading()
            ->striped()
            ->paginated([5, 10, 15, 20]);
    }

    public static function getRelations(): array
    {
        return [
            UserResource\RelationManagers\RolesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
