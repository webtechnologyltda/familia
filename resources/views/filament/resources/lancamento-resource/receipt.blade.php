@php
    use App\Enums\TipoLacamento;
    use App\Filament\Resources\LancamentoResource;
    use App\Support\Financeiro\BRL;
    use App\Support\Financeiro\CategoryBadge;
    use Illuminate\Support\Carbon;

    $status = $entry->settlementStatus();
    $date = $entry->data ? Carbon::parse($entry->data) : null;
    $statusColor = $status?->getColor() ?? 'gray';
@endphp

<div class="ledger-receipt-layout">
    <article class="ledger-receipt" aria-labelledby="ledger-receipt-title">
        <header class="ledger-receipt-header">
            <div class="ledger-receipt-brand">
                <img src="{{ asset('img/camp-shield.png') }}" alt="" width="36" height="36">
                <span>Acampamento de Família</span>
            </div>
            <div class="ledger-receipt-reference">
                <span class="ledger-receipt-code">Nº {{ $entry->getKey() }}</span>
                @if ($date)
                    <time datetime="{{ $date->toDateString() }}">{{ $date->format('d/m/Y') }}</time>
                @endif
            </div>
        </header>

        <div class="ledger-receipt-description">
            <div>
                <p class="ledger-receipt-label">Descrição do lançamento</p>
                <h2 id="ledger-receipt-title">{{ $entry->nome }}</h2>
            </div>
            <div class="ledger-receipt-status" data-status="{{ $statusColor }}">
                @if ($status?->getIcon())
                    <x-filament::icon :icon="$status->getIcon()" aria-hidden="true" />
                @endif
                {{ $status?->getLabel() ?? 'Status não informado' }}
            </div>
        </div>

        <dl class="ledger-receipt-totals">
            <div>
                <dt>Valor total</dt>
                <dd>R$ {{ BRL::format($entry->totalAmount()) }}</dd>
            </div>
            <div>
                <dt>Já pago</dt>
                <dd>R$ {{ BRL::format($entry->paidAmount()) }}</dd>
            </div>
            <div>
                <dt>Saldo em aberto</dt>
                <dd>R$ {{ BRL::format($entry->outstandingAmount()) }}</dd>
            </div>
        </dl>

        <section class="ledger-receipt-section" aria-labelledby="ledger-receipt-details">
            <h3 id="ledger-receipt-details">Dados do lançamento</h3>
            <dl class="ledger-receipt-details">
                <div>
                    <dt>Tipo de lançamento</dt>
                    <dd><x-enum-badge :value="$entry->tipo" /></dd>
                </div>
                <div>
                    <dt>Forma de pagamento</dt>
                    <dd class="ledger-receipt-enum-values">
                        @forelse ($entry->paymentMethods() as $method)
                            <x-enum-badge :value="$method" />
                        @empty
                            Não informada
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt>Categoria</dt>
                    <dd>{{ CategoryBadge::forEntry($entry) }}</dd>
                </div>
                @if ($entry->tipo === TipoLacamento::Despesa)
                    <div>
                        <dt>Comprador</dt>
                        <dd>{{ filled($entry->comprador) ? $entry->comprador : 'Não informado' }}</dd>
                    </div>
                @endif
                @if ($entry->quantidade_parcelas_cartao)
                    <div>
                        <dt>Parcelas no cartão</dt>
                        <dd>{{ $entry->quantidade_parcelas_cartao }}</dd>
                    </div>
                @endif
                @if ($entry->lote_pagamento)
                    <div>
                        <dt>Lote</dt>
                        <dd class="ledger-receipt-code">{{ $entry->lote_pagamento }}</dd>
                    </div>
                @endif
                @if ($origin)
                    <div>
                        <dt>Lançamento de origem</dt>
                        <dd><a class="ledger-receipt-link" href="{{ LancamentoResource::getUrl('view', ['record' => $origin]) }}">Nº {{ $origin->getKey() }}</a></dd>
                    </div>
                @endif
                @if ($refundOrigin)
                    <div>
                        <dt>Estorno do lançamento</dt>
                        <dd><a class="ledger-receipt-link" href="{{ LancamentoResource::getUrl('view', ['record' => $refundOrigin]) }}">Nº {{ $refundOrigin->getKey() }}</a></dd>
                    </div>
                @endif
            </dl>
            <div class="ledger-receipt-note">
                <h4>Observação</h4>
                <p>{{ filled($entry->descricao) ? $entry->descricao : 'Sem observação.' }}</p>
            </div>
        </section>

        @if ($entry->items->isNotEmpty())
            <section class="ledger-receipt-section" aria-labelledby="ledger-receipt-items">
                <h3 id="ledger-receipt-items">Itens do lançamento</h3>
                <table class="ledger-receipt-lines" aria-labelledby="ledger-receipt-items">
                    <thead><tr><th scope="col">Item</th><th scope="col">Valor</th></tr></thead>
                    <tbody>
                        @foreach ($entry->items as $item)
                            <tr>
                                <td>
                                    {{ $item->nome }}
                                    <small>{{ CategoryBadge::render($item->categoria) }}</small>
                                    @if ($family = $itemRegistrations[$item->campista_id] ?? null)
                                        <small>Família <a class="ledger-receipt-link" href="{{ $family['url'] }}">{{ $family['record']->nome }}</a></small>
                                    @endif
                                </td>
                                <td>R$ {{ BRL::format($item->valor_original ?? $item->valor) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if ($payments->isNotEmpty())
            <section class="ledger-receipt-section" aria-labelledby="ledger-receipt-payments">
                <h3 id="ledger-receipt-payments">Histórico de pagamentos</h3>
                <table class="ledger-receipt-lines" aria-labelledby="ledger-receipt-payments">
                    <thead><tr><th scope="col">Pagamento</th><th scope="col">Valor pago</th></tr></thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>
                                    <x-enum-badge :value="$payment->forma_pagamento" fallback="Forma não informada" />
                                    <small>
                                        {{ $payment->data ? Carbon::parse($payment->data)->format('d/m/Y') : 'Data não informada' }}
                                        @if ($payment->isNot($entry) && LancamentoResource::canView($payment))
                                            <a class="ledger-receipt-link" href="{{ LancamentoResource::getUrl('view', ['record' => $payment]) }}">Nº {{ $payment->getKey() }}</a>
                                        @endif
                                    </small>
                                </td>
                                <td>R$ {{ BRL::format(abs($payment->valor)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if ($cardReceipts->isNotEmpty())
            <section class="ledger-receipt-section" aria-labelledby="ledger-receipt-repasses">
                <h3 id="ledger-receipt-repasses">Repasses do cartão</h3>
                <table class="ledger-receipt-lines" aria-labelledby="ledger-receipt-repasses">
                    <thead><tr><th scope="col">Repasse</th><th scope="col">Valor</th></tr></thead>
                    <tbody>
                        @foreach ($cardReceipts as $receipt)
                            <tr>
                                <td>
                                    {{ $receipt->numero_repasse }}/{{ $receipt->total_repasses }}
                                    <x-enum-badge :value="$receipt->status" fallback="Status não informado" />
                                    <small>
                                        @if ($receipt->previsto_em)
                                            Previsto para {{ $receipt->previsto_em->format('d/m/Y') }}
                                        @endif
                                        @if ($receipt->recebido_em)
                                            @if ($receipt->previsto_em) · @endif
                                            Recebido em {{ $receipt->recebido_em->format('d/m/Y') }}
                                        @endif
                                    </small>
                                    @if ($receipt->lancamento_id !== $entry->getKey())
                                        <small>Pagamento nº {{ $receipt->lancamento_id }}</small>
                                    @endif
                                </td>
                                <td>R$ {{ BRL::format($receipt->valor) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    </article>

    @include('filament.resources.lancamento-resource.partials.receipt-sidebar')
</div>
