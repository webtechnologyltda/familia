<aside class="ledger-receipt-sidebar">
    @foreach ($registrations as $linkedRegistration)
        @php($registration = $linkedRegistration['record'])
        <section class="ledger-receipt-aside-card" aria-labelledby="receipt-registration-title-{{ $loop->iteration }}">
            <h2 id="receipt-registration-title-{{ $loop->iteration }}" class="ledger-receipt-aside-heading">
                <x-heroicon-o-user-group aria-hidden="true" />
                Inscrição vinculada
            </h2>
            <div class="ledger-receipt-family-photo">
                <x-heroicon-o-user-group aria-hidden="true" />
                @if ($linkedRegistration['photo'])
                    <img src="{{ $linkedRegistration['photo'] }}" alt="" loading="lazy" referrerpolicy="no-referrer"
                        x-data x-on:error="$el.remove()">
                @endif
            </div>
            <div class="ledger-receipt-family-meta">
                <div>
                    <h3>Família {{ $registration->nome }}</h3>
                    <p>{{ $registration instanceof \App\Models\Campista ? 'Inscrição' : 'Equipe de trabalho' }} #{{ $registration->getKey() }}</p>
                </div>
                @if ($registration->status)
                    <x-filament::badge :color="$registration->status->getColor()" :icon="$registration->status->getIcon()">
                        {{ $registration->status->getLabel() }}
                    </x-filament::badge>
                @endif
            </div>
            <a href="{{ $linkedRegistration['url'] }}" class="ledger-receipt-aside-link">
                Ver ficha da inscrição
                <x-heroicon-o-arrow-up-right aria-hidden="true" />
            </a>
        </section>
    @endforeach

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
