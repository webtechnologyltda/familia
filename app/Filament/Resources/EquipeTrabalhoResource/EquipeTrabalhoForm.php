<?php

namespace App\Filament\Resources\EquipeTrabalhoResource;

use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Filament\Forms\EnumSelectOptions;
use App\Filament\Forms\FamilyRegistrationForm;
use App\Filament\Resources\EquipeTrabalhoResource;
use App\Models\EquipeTrabalho;
use App\Support\Contact\WhatsApp;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;

abstract class EquipeTrabalhoForm
{
    public static function getFormUpdate(?EquipeTrabalho $record = null): array
    {
        $legacy = $record?->exists && ! array_key_exists('formacoes', $record->form_data ?? []);

        return [
            ...self::getFormInformacaoInscricao(),
            ImageEntry::make('avatar_padrao')
                ->hiddenLabel()
                ->state(asset(EquipeTrabalhoResource::DEFAULT_AVATAR))
                ->alt('Família da equipe de trabalho')
                ->square()->imageSize(80)->extraImgAttributes(['class' => 'rounded-xl'])
                ->visible(fn (Get $get): bool => blank($get('avatar_url'))),
            Select::make('grupo_equipe_trabalho_id')->relationship('grupoEquipeTrabalho', 'nome')->label('Grupo da equipe')->searchable()->preload(),
            ...($legacy ? FamilyRegistrationForm::fields() : self::teamFields()),
        ];
    }

    private static function teamFields(): array
    {
        return [
            Section::make('Família e contato')->columns(2)->columnSpanFull()->schema([
                FamilyRegistrationForm::familyNameField(),
                TextInput::make('form_data.email')->label('Endereço de e-mail')->email()->maxLength(255),
                self::phone('telefone_contato', 'Telefone do representante da família'),
                self::phone('telefone_contato1', 'Segundo telefone'),
                self::phone('telefone_contato2', 'Terceiro telefone'),
                View::make('filament.app.components.registration-phones')->visibleOn('view')
                    ->viewData(fn (Get $get): array => ['phones' => WhatsApp::registrationPhones((array) $get('form_data'))]),
                DateTimePicker::make('form_data.respondido_em')->label('Resposta enviada em')->disabled()
                    ->visible(fn (Get $get): bool => filled($get('form_data.respondido_em'))),
                TextEntry::make('form_data.foto_drive')->label('Foto da família')
                    ->visible(fn (Get $get): bool => filled($get('form_data.foto_drive')))
                    ->formatStateUsing(fn () => 'Abrir foto no Google Drive')
                    ->url(fn (EquipeTrabalho $record) => $record->form_data['foto_drive'] ?? null, shouldOpenInNewTab: true),
                FileUpload::make('avatar_url')->label('Foto da família (opcional)')->image()
                    ->hidden(fn (string $operation, Get $get): bool => $operation === 'view' && blank($get('avatar_url')))
                    ->disk('public')->directory('foto-formulario')->visibility('public')->maxSize(4096),
            ]),
            Repeater::make('form_data.familiares')->label('Integrantes da família')
                ->columnSpanFull()->columns(2)->defaultItems(1)->addActionLabel('Adicionar integrante')
                ->minItems(fn (?EquipeTrabalho $record): int => $record?->exists && empty($record->form_data['familiares']) ? 0 : 1)
                ->schema([
                    TextInput::make('nome')->label('Nome e sobrenome')->required()->maxLength(255),
                    DatePicker::make('data_nascimento')->label('Data de nascimento')->format('Y-m-d')->maxDate(today()),
                    TextInput::make('idade_informada')->label('Idade informada na inscrição')->integer()->minValue(0)
                        ->visible(fn (Get $get): bool => filled($get('idade_informada'))),
                    TextInput::make('observacao_integrante')->label('Observação do integrante')
                        ->visible(fn (Get $get): bool => filled($get('observacao_integrante'))),
                ]),
            Section::make('Disponibilidade e experiência')->columnSpanFull()->columns(2)->schema([
                Radio::make('form_data.formacoes')->label('Pode participar das formações em 04, 11, 18 e 25 de janeiro de 2027?')
                    ->options(['Sim' => 'Sim', 'Não' => 'Não'])->inline()->required(),
                Radio::make('form_data.vivencia')->label('Pode participar da vivência em 23/01/2027?')
                    ->options(['Sim' => 'Sim', 'Não' => 'Não'])->inline()->required(),
                TagsInput::make('form_data.edicoes_participou')->label('Em quais edições do Acampamento de Família participou?'),
                TagsInput::make('form_data.edicoes_serviu')->label('Em quais edições a família já serviu?'),
                TagsInput::make('form_data.funcoes_anteriores')->label('Em quais funções a família já serviu?'),
                TagsInput::make('form_data.funcoes_desejadas')->label('Em quais três funções a família gostaria de servir?')
                    ->helperText('As preferências não garantem a escolha do grupo.'),
                Textarea::make('form_data.momento_marcante')->label('Qual momento ou desafio foi mais marcante para a família?')
                    ->rows(4)->columnSpanFull(),
            ]),
        ];
    }

    private static function phone(string $key, string $label): TextInput
    {
        return TextInput::make('form_data.'.$key)->label($label)->tel()->hiddenOn('view')
            ->stripCharacters([' ', '(', ')', '-', '+', '.'])->regex('/^\d{8,15}$/');
    }

    public static function getFormInformacaoInscricao(): array
    {
        return [
            Section::make('Informação da Inscrição')
                ->icon('heroicon-o-information-circle')
                ->columns([
                    'sm' => 2,
                ])
                ->columnSpan([
                    'default' => 1,
                    'lg' => 2,
                ])
                ->schema([
                    EnumSelectOptions::apply(Select::make('status'), StatusInscricaoEquipeTrabalho::class)
                        ->columnSpan([
                            'default' => 1,
                        ])
                        ->searchable()
                        ->label('Status da Inscrição')
                        ->live()
                        ->preload()
                        ->default(StatusInscricaoEquipeTrabalho::Pendente),

                    Textarea::make('descricao')
                        ->label('Observações')
                        ->rows(3)
                        ->placeholder('Observações sobre a inscricão.')
                        ->columnSpan([
                            'default' => 1,
                        ]),
                ]),
        ];
    }
}
