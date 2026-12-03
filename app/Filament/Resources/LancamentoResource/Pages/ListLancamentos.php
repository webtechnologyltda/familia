<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Actions\AllocateFamilyPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Filament\Resources\LancamentoResource;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use Filament\Actions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use App\Support\Financeiro\BRL;
use App\Filament\Forms\Components\MoneyInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;

class ListLancamentos extends ListRecords
{
    use Concerns\HasLancamentoHelpAction;

    protected static string $resource = LancamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->lancamentoHelpAction(),
            Actions\CreateAction::make(),
            Actions\Action::make('ratear')
                ->label('Receber por inscrição')
                ->authorize(fn () => auth()->user()->can('update_lancamento'))
                ->schema([
                    Select::make('forma')->label('Forma de pagamento')->options([1 => 'Pix', 2 => 'Dinheiro', 3 => 'Cartão'])->live()->required(),
                    TextInput::make('parcelas')->label('Parcelas no cartão')->integer()->minValue(1)
                        ->maxValue(fn () => app(GeneralSettings::class)->cartao_maximo_parcelas)
                        ->default(1)->visible(fn (Get $get) => (int) $get('forma') === FormaPagamento::Cartao->value)->required(),
                    Repeater::make('items')->label('Rateio por inscrição')->minItems(1)->required()->schema([
                        Select::make('charge')->label('Cobrança pendente')->options(fn () => Lancamento::cobrancasDeInscricoesHabilitadas()->where('status', StatusLacamento::Pendente)->orderBy('nome')->get(['id', 'nome', 'valor'])->mapWithKeys(fn ($entry) => [$entry->id => $entry->nome.' (#'.$entry->id.') · R$ '.BRL::format($entry->valor)]))->searchable()->distinct()->required(),
                        MoneyInput::make('amount')->label('Valor recebido')->centsBetween(1, 2147483647)->required(),
                    ]),
                ])
                ->action(function (array $data) {
                    $amounts = [];
                    foreach ($data['items'] as $item) {
                        $amounts[$item['charge']] = $item['amount'];
                    }
                    AllocateFamilyPayment::execute($amounts, FormaPagamento::from((int) $data['forma']), (int) ($data['parcelas'] ?? 1));
                    Notification::make()->success()->title('Pagamento registrado')->send();
                }),
            Actions\Action::make('lote')
                ->label('Registrar lançamentos em lote')
                ->authorize(fn () => auth()->user()->can('create', Lancamento::class))
                ->url(fn () => LancamentoResource::getUrl('batch')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LancamentoResource\Widgets\StatsFinanceiro::class,
        ];
    }
}
