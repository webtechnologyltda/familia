<?php

namespace App\Filament\Forms;

use App\Support\Campistas\ParishCommunityLabels;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;

class FamilyRegistrationForm
{
    public static function fields(bool $terms = false): array
    {
        $sizes = ['2', '4', '6', '8', '10', '12', '14', 'PP', 'P', 'M', 'G', 'GG', 'EG', 'X1'];
        $fields = [
            Section::make('Família')->columnSpanFull()->columns(2)->schema([
                TextInput::make('nome')->label('Sobrenome da família')->required()->maxLength(255),
                FileUpload::make('avatar_url')->label('Foto da família')->image()->maxSize(4096)
                    ->disk('public')->visibility('public')->directory('foto-formulario')->required(),
                TextInput::make('form_data.telefone_contato')->label('Telefone de contato')->tel()->required(),
                TextInput::make('form_data.telefone_contato1')->label('Segundo telefone')->tel(),
            ]),
            Repeater::make('form_data.familiares')->columnSpanFull()->label('Integrantes da família')
                ->minItems(1)->required()->defaultItems(1)->columns(2)->addActionLabel('Adicionar familiar')
                ->itemLabel(fn (array $state) => $state['nome'] ?? null)->schema([
                    TextInput::make('nome')->label('Nome do integrante')->maxLength(255)->required(),
                    TextInput::make('Idade')->label('Idade')->integer()->minValue(0)->maxValue(120)->required(),
                    Select::make('parentesco')->options(['Pai' => 'Pai', 'Mãe' => 'Mãe', 'Mae' => 'Mãe', 'Filhos' => 'Filhos', 'Avos' => 'Avós', 'Outro' => 'Outro'])->required(),
                    Select::make('tamanho_camiseta')->label('Camiseta')->options(array_combine($sizes, $sizes) + ['O' => 'Outro'])->required()->live(),
                    TextInput::make('tamanho_camiseta_outro')->label('Outro tamanho')->visible(fn (Get $get) => $get('tamanho_camiseta') === 'O')->required(),
                    Radio::make('toma_remedio')->label('Toma medicamento?')->boolean()->required()->live(),
                    Textarea::make('remedio')->label('Medicamentos e horários')->visible(fn (Get $get) => (bool) $get('toma_remedio'))->required(),
                    Radio::make('tem_recomendacao')->label('Há recomendações especiais?')->boolean()->required()->live(),
                    Textarea::make('recomendacao')->label('Recomendações')->visible(fn (Get $get) => (bool) $get('tem_recomendacao'))->required(),
                    Select::make('paroquia')->label('Paróquia')->options(ParishCommunityLabels::parishOptions())->live()
                        ->afterStateUpdated(fn (Set $set) => $set('comunidade', null)),
                    Select::make('comunidade')->label('Comunidade')->options(fn (Get $get) => ParishCommunityLabels::communityOptions($get('paroquia')))
                        ->visible(fn (Get $get) => ParishCommunityLabels::communityOptions($get('paroquia')) !== []),
                    TextInput::make('outra_comunidade')->label('Outra paróquia ou comunidade')->maxLength(255)->visible(fn (Get $get) => (string) $get('paroquia') === '2'),
                    Radio::make('ja_participou_retiro')->label('Já participou de um retiro?')->boolean()->required(),
                ]),
            Section::make('Endereço')->columnSpanFull()->columns(2)->schema([
                TextInput::make('form_data.cep')->label('CEP')->mask('99999-999')->required()
                    ->suffixAction(Action::make('buscarCep')->label('Buscar CEP')->icon('heroicon-o-magnifying-glass')
                        ->action(function (Get $get, Set $set) {
                            $cep = preg_replace('/\D/', '', (string) $get('form_data.cep'));
                            if (strlen($cep) !== 8) {
                                return;
                            }
                            try {
                                $info = Http::timeout(4)->get("https://viacep.com.br/ws/{$cep}/json/")->throw()->json();
                            } catch (HttpClientException) {
                                $info = [];
                            }
                            if (empty($info['localidade'])) {
                                Notification::make()->warning()->title('CEP indisponível. Preencha o endereço manualmente.')->send();

                                return;
                            }
                            foreach (['rua' => 'logradouro', 'bairro' => 'bairro', 'cidade' => 'localidade', 'estado' => 'uf'] as $field => $key) {
                                $set('form_data.'.$field, $info[$key] ?? '');
                            }
                        })),
                TextInput::make('form_data.rua')->label('Rua')->required(),
                TextInput::make('form_data.numero')->label('Número')->required(),
                TextInput::make('form_data.ponto_referencia')->label('Ponto de referência'),
                TextInput::make('form_data.bairro')->label('Bairro')->required(),
                TextInput::make('form_data.cidade')->label('Cidade')->required(),
                TextInput::make('form_data.estado')->label('Estado')->required(),
            ]),
        ];
        if ($terms) {
            $fields[] = Checkbox::make('form_data.aceite_termo_inscricao')->label(new HtmlString('Aceito os <a href="/termos-inscricao" target="_blank">termos de inscrição</a>'))->accepted();
            $fields[] = Checkbox::make('form_data.aceitar_politica_privacidade')->label(new HtmlString('Aceito a <a href="/politica-privacidade" target="_blank">política de privacidade</a>'))->accepted();
        }

        return $fields;
    }
}
