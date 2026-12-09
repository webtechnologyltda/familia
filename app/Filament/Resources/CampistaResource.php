<?php

namespace App\Filament\Resources;

use App\Actions\CancelFamilyRegistration;
use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Filament\Actions\ExportRegistrationData;
use App\Filament\Resources\CampistaResource\CampistaForm;
use App\Filament\Resources\CampistaResource\CampistaTable;
use App\Filament\Resources\CampistaResource\Pages;
use App\Models\Campista;
use App\Support\FamilyRegistration;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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
                    ->options(StatusInscricao::class),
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
                Group::make('forma_pagamento')
                    ->label('Forma de Pagamento'),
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
                Action::make('Pago')
                    ->action(fn (Campista $record, array $data) => FamilyRegistration::save($record, [
                        'form_data' => Arr::only($data, ['comprovante_nome', 'comprovante']),
                        'status' => StatusInscricao::Pago,
                        'dia_pagamento' => now(),
                        'forma_pagamento' => $data['forma_pagamento'],
                        'observacoes' => $data['observacoes'],
                    ]))
                    ->visible(fn (Campista $record) => $record->status == StatusInscricao::Pendente && auth()->user()->can('update', $record))
                    ->requiresConfirmation()
                    ->fillForm(fn (Campista $record): array => [
                        'observacoes' => $record->observacoes,
                    ])
                    ->form([
                        Select::make('forma_pagamento')
                            ->columnSpan(2)
                            ->options(FormaPagamento::class)->required(),
                        Textarea::make('observacoes')
                            ->label('Observação')
                            ->rows(5)
                            ->columnSpan(2),
                        TextInput::make('comprovante_nome')
                            ->label('Nome Comprovante'),
                        FileUpload::make('comprovante')
                            ->placeholder('Tamanho max.: 2MB')
                            ->hint('Tamanho máximo: 2MB')
                            ->label('Documento')
                            ->downloadable()
                            ->openable()
                            ->multiple()
                            ->maxSize(2048)
                            ->uploadingMessage('Carregando...')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->previewable(true)
                            ->columnSpan(2),

                    ])
                    ->color('warning')
                    ->iconButton()
                    ->tooltip('Marcar como pago')
                    ->icon('heroicon-s-credit-card')
                    ->icon('heroicon-s-credit-card'),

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
                    ->action(function (Campista $record, array $data): void {
                        $refund = (bool) ($data['estornar'] ?? false);
                        abort_if($refund && ! auth()->user()->can('refund_family_registration'), 403);

                        CancelFamilyRegistration::execute($record, $data['observacoes'], $refund);
                    })
                    ->visible(fn (Campista $record) => $record->status !== StatusInscricao::Cancelado)
                    ->requiresConfirmation()
                    ->color('danger')
                    ->iconButton()
                    ->tooltip('Cancelar Inscrição')
                    ->fillForm(fn (Campista $record): array => [
                        'observacoes' => $record->observacoes,
                    ])
                    ->form([
                        Toggle::make('estornar')->label('Registrar estorno da cobrança paga')
                            ->visible(fn (Campista $record) => $record->status === StatusInscricao::Pago && auth()->user()->can('refund_family_registration'))
                            ->default(false),
                        Textarea::make('observacoes')
                            ->label('Observação')
                            ->placeholder('Motivo do Cancelamento')
                            ->rows(5)
                            ->columnSpan(2),
                    ])
                    ->icon('heroicon-s-arrow-left-on-rectangle')
                    ->icon('heroicon-s-arrow-left-on-rectangle'),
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
