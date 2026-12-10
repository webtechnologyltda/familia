<?php

namespace App\Filament\Resources;

use App\Actions\CancelFamilyRegistration;
use App\Enums\StatusInscricao;
use App\Filament\Actions\ExportRegistrationData;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Resources\CampistaResource\CampistaForm;
use App\Filament\Resources\CampistaResource\CampistaTable;
use App\Filament\Resources\CampistaResource\Pages;
use App\Models\Campista;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CampistaResource extends Resource
{
    protected static ?string $model = Campista::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = 'Gestão Acampamento';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?string $label = 'Família';

    protected static ?string $pluralLabel = 'Famílias';

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                ...CampistaForm::getFormResource(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(
                CampistaTable::getListTableColumns()
            )
            ->filters([
                SelectFilter::make('status')
                    ->searchable()
                    ->preload()
                    ->multiple()
                    ->label('Status')
                    ->options(StatusInscricao::class)
                    ->modifyFormFieldUsing(fn (Select $select) => EnumSelectOptions::apply($select, StatusInscricao::class)),
                SelectFilter::make('tribo_id')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->selectablePlaceholder('Sem tribo definida')
                    ->label('Tribo')
                    ->relationship('tribo', 'cor'),
                Tables\Filters\TernaryFilter::make('presenca')
                    ->label('Presença')
                    ->placeholder('Todos')
                    ->trueLabel('Presensas confirmadas')
                    ->falseLabel('Presenças pendentes'),

            ])
            ->groups([
                Group::make('status')
                    ->label('Status'),
                Group::make('presenca')
                    ->label('Presença'),
                Group::make('tribo.cor')
                    ->label('Tribo'),
            ])
            ->extremePaginationLinks()
            ->deferLoading()
            ->striped()
            ->recordUrl(
                fn (Model $record): string => route('filament.admin.resources.campistas.view', ['record' => $record]),
            )
            ->actions([
                Action::make('convite')
                    ->label('Convite da lista de espera')
                    ->authorize(fn (Campista $record) => auth()->user()->can('update', $record) && auth()->user()->can('invite_waitlisted_family'))
                    ->visible(fn (Campista $record) => $record->status === StatusInscricao::Espera)
                    ->modalSubmitAction(false)
                    ->modalContent(function (Campista $record) {
                        abort_unless(auth()->user()->can('update', $record) && auth()->user()->can('invite_waitlisted_family'), 403);
                        $record->newQuery()->whereKey($record->id)->whereNull('invitation_key')->update(['invitation_key' => (string) Str::uuid()]);
                        $key = $record->refresh()->invitation_key;

                        return view('filament.invitation-link', ['url' => URL::temporarySignedRoute('family.invitation', now()->addDays(2), ['family' => $record, 'key' => $key])]);
                    }),
                Action::make('Presença')
                    ->action(fn (Campista $record) => $record->update([
                        'presenca' => true,
                    ]))
                    ->modalHeading('Confirmar Presença no Acampamento')
                    ->visible(fn (Campista $record) => ! $record->presenca && $record->status == StatusInscricao::Pago && auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->color('success')
                    ->iconButton()
                    ->tooltip('Confirmar Presença no Acampamento')
                    ->icon('heroicon-o-hand-thumb-up')
                    ->modalIcon('heroicon-o-hand-thumb-up'),

                Action::make('Remover Presença')
                    ->action(fn (Campista $record) => $record->update([
                        'presenca' => false,
                    ]))
                    ->modalHeading('Remover Presença no Acampamento')
                    ->visible(fn (Campista $record) => $record->presenca && $record->status == StatusInscricao::Pago && auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->color('danger')
                    ->iconButton()
                    ->tooltip('Remover a presença no Acampamento')
                    ->icon('heroicon-o-hand-thumb-down')
                    ->modalIcon('heroicon-o-hand-thumb-down'),

                Action::make('Cancelar')
                    ->authorize(fn (Campista $record) => auth()->user()->can('update', $record))
                    ->action(fn (Campista $record, array $data) => CancelFamilyRegistration::execute($record, $data['observacoes'], false))
                    ->visible(fn (Campista $record) => $record->status !== StatusInscricao::Cancelado)
                    ->requiresConfirmation()
                    ->color('danger')
                    ->iconButton()
                    ->tooltip('Cancelar Inscrição')
                    ->fillForm(fn (Campista $record): array => [
                        'observacoes' => $record->observacoes,
                    ])
                    ->form([
                        Textarea::make('observacoes')
                            ->label('Observação')
                            ->placeholder('Motivo do Cancelamento')
                            ->rows(5)
                            ->columnSpan(2),
                    ])
                    ->icon('heroicon-o-no-symbol'),
                EditAction::make()
                    ->label('Editar'),
            ])
            ->paginationPageOptions([5, 10, 30, 50])
            ->extremePaginationLinks()
            ->defaultSort('id', 'desc')
            ->bulkActions([
                ExportRegistrationData::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampistas::route('/'),
            'create' => Pages\CreateCampista::route('/create'),
            'edit' => Pages\EditCampista::route('/{record}/edit'),
            'view' => Pages\ViewCampista::route('/{record}'),
        ];
    }

}
