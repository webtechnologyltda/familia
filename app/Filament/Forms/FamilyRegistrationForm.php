<?php

namespace App\Filament\Forms;

use App\Support\Campistas\ParishCommunityLabels;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\HtmlString;
use JeffersonGoncalves\Filament\CepField\Forms\Components\CepInput;

class FamilyRegistrationForm
{
    public static function fields(): array
    {
        return [
            Section::make('Família')->columnSpanFull()->columns(2)->schema(self::familyFields()),
            self::members(),
            Section::make('Endereço')->columnSpanFull()->columns(2)->schema(self::addressFields()),
        ];
    }

    public static function publicSteps(string $submitLabel): array
    {
        return [
            Wizard::make([
                Step::make('Família')->columns(2)->schema([
                    self::stepHeading('Dados da família'),
                    ...self::familyFields(public: true),
                ]),
                Step::make('Integrantes')->schema([self::stepHeading('Integrantes da família'), self::members()]),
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
        $name = TextInput::make('nome')->label('Sobrenome da família')->required()->maxLength(255);
        $photo = FileUpload::make('avatar_url')->label('Foto da família')
            ->acceptedFileTypes($public ? ['image/jpeg', 'image/png', 'image/webp'] : ['image/*'])
            ->maxSize(4096)
            ->disk('public')->visibility('public')->directory('foto-formulario')->required();
        $phones = [
            BrazilianPhoneInput::make('form_data.telefone_contato')->label('Telefone de contato')->required(),
            BrazilianPhoneInput::make('form_data.telefone_contato1')->label('Segundo telefone'),
        ];

        if ($public) {
            $photo->rule('extensions:jpg,jpeg,png,webp')
                ->helperText('Use JPG, JPEG, PNG ou WebP de até 4 MB.')
                ->validationMessages([
                    'mimetypes' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                    'extensions' => 'Envie uma foto em JPG, JPEG, PNG ou WebP.',
                ]);

            return [$name->columnSpanFull(), ...$phones, $photo->columnSpanFull()->placeholder('Selecionar foto')];
        }

        return [$name, $photo, ...$phones];
    }

    public static function members(): Repeater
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
                Select::make('parentesco')->options(['Pai' => 'Pai', 'Mãe' => 'Mãe', 'Mae' => 'Mãe', 'Filhos' => 'Filhos', 'Avos' => 'Avós', 'Outro' => 'Outro'])->required(),
                Select::make('tamanho_camiseta')->label('Camiseta')->options(array_combine($sizes, $sizes) + ['O' => 'Outro'])->required()->live(),
                TextInput::make('tamanho_camiseta_outro')->label('Outro tamanho')->visible(fn (Get $get) => $get('tamanho_camiseta') === 'O')->required(),
                Radio::make('toma_remedio')->label('Precisa tomar algum medicamento durante o acampamento?')->boolean()->required()->live(),
                Textarea::make('remedio')->label('Quais medicamentos e em quais horários?')->visible(fn (Get $get) => (bool) $get('toma_remedio'))->required(),
                Radio::make('medicamento_controlado')->label('Algum desses medicamentos é de uso controlado?')
                    ->boolean()->visible(fn (Get $get) => (bool) $get('toma_remedio'))->required()->live(),
                Textarea::make('medicamento_controlado_observacao')->label('Qual é o medicamento controlado e o que a equipe deve observar?')
                    ->visible(fn (Get $get) => (bool) $get('toma_remedio') && (bool) $get('medicamento_controlado'))->required(),
                Radio::make('tem_recomendacao')->label('Há recomendação médica ou algum cuidado especial que a equipe precisa observar?')->boolean()->required()->live(),
                Textarea::make('recomendacao')->label('Descreva a recomendação ou o cuidado especial')->visible(fn (Get $get) => (bool) $get('tem_recomendacao'))->required(),
                Select::make('paroquia')->label('Paróquia')->options(ParishCommunityLabels::parishOptions())->live()
                    ->afterStateUpdated(fn (Set $set) => $set('comunidade', null)),
                Select::make('comunidade')->label('Comunidade')->options(fn (Get $get) => ParishCommunityLabels::communityOptions($get('paroquia')))
                    ->visible(fn (Get $get) => ParishCommunityLabels::communityOptions($get('paroquia')) !== []),
                TextInput::make('outra_comunidade')->label('Outra paróquia ou comunidade')->maxLength(255)->visible(fn (Get $get) => (string) $get('paroquia') === '2'),
                Radio::make('ja_participou_retiro')->label('Já participou de um retiro?')->boolean()->required(),
            ]);
    }

    public static function addressFields(): array
    {
        return [
            CepInput::make('form_data.cep')->label('CEP')->required()
                ->inputMode('numeric')->autocomplete('postal-code')
                ->regex('/^\d{5}-\d{3}$/')->live(onBlur: true)
                ->setStreetField('form_data.rua')
                ->setNeighborhoodField('form_data.bairro')
                ->setCityField('form_data.cidade')
                ->setStateField('form_data.estado')
                ->setErrorMessage('Endereço não encontrado. Confira o CEP ou preencha o endereço manualmente.'),
            TextInput::make('form_data.rua')->label('Rua')->required(),
            TextInput::make('form_data.numero')->label('Número')->required(),
            TextInput::make('form_data.ponto_referencia')->label('Ponto de referência'),
            TextInput::make('form_data.bairro')->label('Bairro')->required(),
            TextInput::make('form_data.cidade')->label('Cidade')->required(),
            TextInput::make('form_data.estado')->label('Estado')->required(),
        ];
    }
}
