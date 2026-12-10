<?php

namespace App\Filament\Forms;

use App\Filament\Forms\Components\RegistrationCepInput;
use App\Support\Campistas\FamilyMemberRole;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\Contact\WhatsApp;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\HtmlString;

class FamilyRegistrationForm
{
    public static function fields(bool $collectSex = false): array
    {
        return [
            Section::make('Família')->columnSpanFull()->columns(2)->schema(self::familyFields()),
            self::members(collectSex: $collectSex),
            Section::make('Endereço')->columnSpanFull()->columns(2)->schema(self::addressFields()),
        ];
    }

    public static function publicSteps(string $submitLabel, bool $collectSex = false): array
    {
        return [
            Wizard::make([
                Step::make('Família')->columns(2)->schema([
                    self::stepHeading('Dados da família'),
                    ...self::familyFields(public: true),
                ]),
                Step::make('Integrantes')->schema([
                    self::stepHeading('Integrantes da família'),
                    self::members(public: true, collectSex: $collectSex),
                ]),
                Step::make('Endereço e termos')->columns(2)->schema([
                    self::stepHeading('Endereço e termos'),
                    ...self::addressFields(),
                    Checkbox::make('form_data.aceite_termo_inscricao')->label(new HtmlString('Aceito os <a href="/termos-inscricao" target="_blank">termos de inscrição</a>'))->accepted()->columnSpanFull(),
                    Checkbox::make('form_data.aceitar_politica_privacidade')->label(new HtmlString('Aceito a <a href="/politica-privacidade" target="_blank">política de privacidade</a>'))->accepted()->columnSpanFull(),
                ]),
            ])->columnSpanFull()
                ->nextAction(fn (Action $action) => $action->label('Continuar')->icon('heroicon-m-arrow-right')->iconPosition('after'))
                ->previousAction(fn (Action $action) => $action->label('Voltar'))
                ->submitAction(view('components.registration-submit', ['label' => $submitLabel])),
        ];
    }

    private static function stepHeading(string $heading): View
    {
        return View::make('components.camp-step-heading')->viewData(['heading' => $heading])->columnSpanFull();
    }

    public static function familyFields(bool $public = false): array
    {
        [$name, $photo] = self::identityFields($public);

        return $public
            ? [$name->columnSpanFull(), ...self::contactFields(), ...self::participationFields(), $photo->columnSpanFull()->placeholder('Selecionar foto')]
            : [$name, $photo, ...self::contactFields(), ...self::participationFields()];
    }

    public static function familyNameField(): TextInput
    {
        return TextInput::make('nome')->label('Sobrenome da família')->required()->maxLength(255);
    }

    private static function identityFields(bool $public = false): array
    {
        $name = self::familyNameField();
        $photo = FileUpload::make('avatar_url')->label('Foto da família')
            ->acceptedFileTypes($public ? ['image/jpeg', 'image/png', 'image/webp'] : ['image/*'])
            ->maxSize(4096)
            ->disk('public')->visibility('public')->directory('foto-formulario')->required();

        if ($public) {
            $photo->rule('extensions:jpg,jpeg,png,webp')
                ->helperText('Use JPG, JPEG, PNG ou WebP de até 4 MB.')
                ->validationMessages([
                    'mimetypes' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                    'extensions' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                ]);
        }

        return [$name, $photo];
    }

    public static function contactFields(): array
    {
        return [
            BrazilianPhoneInput::make('form_data.telefone_contato')->label('Telefone de contato')->required()->hiddenOn('view'),
            BrazilianPhoneInput::make('form_data.telefone_contato1')->label('Segundo telefone')->hiddenOn('view'),
            View::make('filament.app.components.registration-phones')
                ->visibleOn('view')
                ->viewData(fn (Get $get): array => ['phones' => WhatsApp::registrationPhones((array) $get('form_data'))]),
        ];
    }

    public static function participationFields(): array
    {
        return [
            Select::make('form_data.paroquia')->label('Paróquia da família')->options(ParishCommunityLabels::parishOptions())->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('form_data.comunidade', null);
                    $set('form_data.outra_comunidade', null);
                }),
            Select::make('form_data.comunidade')->label('Comunidade da família')
                ->options(fn (Get $get) => ParishCommunityLabels::communityOptions($get('form_data.paroquia')))
                ->visible(fn (Get $get) => ParishCommunityLabels::communityOptions($get('form_data.paroquia')) !== []),
            TextInput::make('form_data.outra_comunidade')->label('Nome da paróquia ou comunidade')->maxLength(255)
                ->visible(fn (Get $get) => (string) $get('form_data.paroquia') === '2'),
        ];
    }

    public static function members(bool $public = false, bool $collectSex = false): Repeater
    {
        $sizes = ['2', '4', '6', '8', '10', '12', '14', 'PP', 'P', 'M', 'G', 'GG', 'EG', 'X1'];

        return Repeater::make('form_data.familiares')->columnSpanFull()->label('Integrantes da família')
            ->minItems(1)->required()->defaultItems(1)->columns(2)->addActionLabel('Adicionar familiar')
            ->itemLabel(fn (array $state) => $state['nome'] ?? null)->schema([
                TextInput::make('nome')->label('Nome do integrante')->maxLength(255)->required(),
                DatePicker::make('data_nascimento')->label('Data de nascimento')
                    ->format('Y-m-d')->maxDate(fn () => today())
                    ->minDate(fn () => today()->subYearsNoOverflow(121)->addDay())
                    ->required(),
                Select::make('parentesco')->label('Vínculo com o responsável pela inscrição')
                    ->options($public ? [FamilyMemberRole::REGISTRANT => 'Eu (responsável pela inscrição)'] + FamilyMemberRole::LABELS : FamilyMemberRole::LABELS)
                    ->helperText($public ? 'Se este cadastro é o seu, escolha “Eu”. Para os demais, indique o vínculo com você.' : 'Indique quem fez a inscrição e o vínculo dos demais integrantes com essa pessoa.')
                    ->formatStateUsing(fn (?string $state) => $state === 'Mae' ? 'Mãe' : $state)
                    ->live()
                    ->disableOptionWhen(fn (string $value, ?string $state, Get $get): bool => $value === FamilyMemberRole::REGISTRANT
                        && $state !== FamilyMemberRole::REGISTRANT
                        && collect($get('../../familiares'))->contains('parentesco', FamilyMemberRole::REGISTRANT))
                    ->distinct(fn (?string $state): bool => $state === FamilyMemberRole::REGISTRANT)
                    ->validationMessages(['distinct' => 'Apenas um integrante pode ser o responsável pela inscrição.'])
                    ->required(),
                Select::make('tamanho_camiseta')->label('Camiseta')->options(array_combine($sizes, $sizes) + ['O' => 'Outro'])->required()->live(),
                TextInput::make('tamanho_camiseta_outro')->label('Outro tamanho')->visible(fn (Get $get) => $get('tamanho_camiseta') === 'O')->required(),
                ...($collectSex ? [
                    Select::make('sexo')->label('Sexo')->options(['M' => 'Masculino', 'F' => 'Feminino'])
                        ->placeholder('Não informado'),
                ] : []),
                Grid::make(2)->columnSpanFull()->schema([
                    Radio::make('toma_remedio')->label('Precisa tomar algum medicamento durante o acampamento?')->boolean()->required()->live(),
                    Textarea::make('remedio')->label('Quais medicamentos e em quais horários?')->visible(fn (Get $get) => (bool) $get('toma_remedio'))->required(),
                ]),
                Grid::make(2)->columnSpanFull()->visible(fn (Get $get) => (bool) $get('toma_remedio'))->schema([
                    Radio::make('medicamento_controlado')->label('Algum desses medicamentos é de uso controlado?')->boolean()->required()->live(),
                    Textarea::make('medicamento_controlado_observacao')->label('Qual é o medicamento controlado e o que a equipe deve observar?')
                        ->visible(fn (Get $get) => (bool) $get('medicamento_controlado'))->required(),
                ]),
                Grid::make(2)->columnSpanFull()->schema([
                    Radio::make('tem_recomendacao')->label('Há recomendação médica ou algum cuidado especial que a equipe precisa observar?')->boolean()->required()->live(),
                    Textarea::make('recomendacao')->label('Descreva a recomendação ou o cuidado especial')->visible(fn (Get $get) => (bool) $get('tem_recomendacao'))->required(),
                ]),
                Grid::make(2)->columnSpanFull()->schema([
                    Radio::make('ja_participou_retiro')->label('Já participou de algum retiro ou acampamento?')->boolean()->required()->live(),
                    Textarea::make('retiros_acampamentos')->label('De quais retiros ou acampamentos participou?')
                        ->visible(fn (Get $get) => (bool) $get('ja_participou_retiro')),
                ]),
            ]);
    }

    public static function addressFields(): array
    {
        return [
            RegistrationCepInput::make('form_data.cep')->label('CEP')->required(),
            TextInput::make('form_data.rua')->label('Rua')->required(),
            TextInput::make('form_data.numero')->label('Número')->required(),
            TextInput::make('form_data.ponto_referencia')->label('Ponto de referência'),
            TextInput::make('form_data.bairro')->label('Bairro')->required(),
            TextInput::make('form_data.cidade')->label('Cidade')->required(),
            TextInput::make('form_data.estado')->label('Estado')->required(),
        ];
    }
}
