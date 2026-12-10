@php
    use App\Filament\Resources\LancamentoResource;
    use App\Support\Financeiro\BRL;
    use Illuminate\Support\Carbon;
@endphp

@if ($ledgerEntries->isNotEmpty())
    <section class="family-sheet-ledger-card" aria-labelledby="family-ledger-title">
        <h3 id="family-ledger-title">Lançamentos vinculados</h3>
        <ul class="family-sheet-ledger">
            @foreach ($ledgerEntries as $entry)
                @php
                    $status = $entry->settlementStatus();
                    $amount = $entry->items->isNotEmpty()
                        ? $entry->items->sum(fn ($item) => $item->valor_original ?? $item->valor)
                        : $entry->totalAmount();
                @endphp
                <li>
                    <a href="{{ LancamentoResource::getUrl('view', ['record' => $entry]) }}">
                        <div class="family-sheet-ledger-label">
                            <strong>{{ $entry->nome }}</strong>
                            <span>
                                Nº {{ $entry->getKey() }}
                                @if ($entry->data) · {{ Carbon::parse($entry->data)->format('d/m/Y') }} @endif
                                @if ($entry->isPaymentFragment()) · Pagamento parcial @endif
                                @if ($entry->estorno_de) · Estorno @endif
                            </span>
                        </div>
                        <div class="family-sheet-ledger-value">
                            <strong>R$ {{ BRL::format($amount) }}</strong>
                            @if ($status)
                                <x-filament::badge :color="$status->getColor()" :icon="$status->getIcon()">
                                    {{ $status->getLabel() }}
                                </x-filament::badge>
                            @endif
                        </div>
                        <x-heroicon-o-chevron-right class="family-sheet-ledger-arrow" aria-hidden="true" />
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
