<aside class="ledger-receipt-sidebar">
    @include('filament.resources.lancamento-resource.partials.registration-cards')

    <section class="ledger-receipt-aside-card" aria-labelledby="receipt-attachments-title">
        <h2 id="receipt-attachments-title" class="ledger-receipt-aside-heading">
            <x-heroicon-o-paper-clip aria-hidden="true" />
            Comprovantes
        </h2>
        @if ($attachments)
            @include('filament.resources.lancamento-resource.partials.proof-preview')
        @else
            <p class="ledger-receipt-aside-empty">Nenhum comprovante anexado.</p>
        @endif
    </section>
</aside>
