@if ($registrations)
    <div class="ledger-registration-summary">
        @foreach ($registrations as $linkedRegistration)
            @php($registration = $linkedRegistration['record'])
            <section class="ledger-receipt-aside-card" aria-labelledby="ledger-registration-title-{{ $loop->iteration }}">
                <h2 id="ledger-registration-title-{{ $loop->iteration }}" class="ledger-receipt-aside-heading">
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
                <a href="{{ $linkedRegistration['url'] }}" class="ledger-receipt-aside-link"
                    @if ($openInNewTab ?? false) target="_blank" rel="noopener" @endif>
                    Ver ficha da inscrição
                    <x-heroicon-o-arrow-up-right aria-hidden="true" />
                </a>
            </section>
        @endforeach
    </div>
@endif
