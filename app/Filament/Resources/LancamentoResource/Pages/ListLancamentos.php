<?php

namespace App\Filament\Resources\LancamentoResource\Pages;

use App\Actions\AllocateFamilyPayment;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Filament\Resources\LancamentoResource;
use App\Filament\Resources\LancamentoResource\Forms\LancamentoForm;
use App\Models\Lancamento;
use Filament\Actions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLancamentos extends ListRecords
{
    protected static string $resource = LancamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('ratear')
                ->label('Receber por inscrição')
                ->authorize(fn () => auth()->user()->can('update_lancamento'))
                ->schema([
                    Select::make('forma')->label('Forma de pagamento')->options([1 => 'Pix', 2 => 'Dinheiro', 3 => 'Cartão'])->required(),
                    Repeater::make('items')->label('Rateio por família ou equipe')->minItems(1)->required()->schema([
                        Select::make('charge')->label('Cobrança pendente')->options(fn () => Lancamento::whereNotNull('registration_id')->where('status', StatusLacamento::Pendente)->orderBy('nome')->get(['id', 'nome', 'valor'])->mapWithKeys(fn ($entry) => [$entry->id => $entry->nome.' (#'.$entry->id.') · R$ '.number_format($entry->valor / 100, 2, ',', '.')]))->searchable()->distinct()->required(),
                        TextInput::make('amount')->label('Valor recebido')->prefix('R$')->numeric()->minValue(0.01)->step(0.01)->required(),
                    ]),
                ])
                ->action(function (array $data) {
                    $amounts = [];
                    foreach ($data['items'] as $item) {
                        $amounts[$item['charge']] = (int) round($item['amount'] * 100);
                    }
                    AllocateFamilyPayment::execute($amounts, FormaPagamento::from((int) $data['forma']));
                    Notification::make()->success()->title('Pagamento registrado')->send();
                }),
            Actions\Action::make('lote')
                ->label('Registrar lançamentos em lote')
                ->authorize(fn () => auth()->user()->can('create', Lancamento::class))
                ->schema([
                    Repeater::make('lancamentos')->label('Lançamentos')->minItems(1)->required()
                        ->schema(LancamentoForm::getFormSchema()),
                ])
                ->databaseTransaction()
                ->action(function (array $data) {
                    foreach ($data['lancamentos'] as $values) {
                        $values['valor'] = abs($values['valor']) * ((int) $values['tipo'] === TipoLacamento::Despesa->value ? -1 : 1);
                        Lancamento::create($values + ['user_id' => auth()->id()]);
                    }
                    Notification::make()->title('Lote registrado')->success()->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LancamentoResource\Widgets\StatsFinanceiro::class,
        ];
    }
}
