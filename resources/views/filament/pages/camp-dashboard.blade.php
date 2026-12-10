<x-filament-panels::page>
    <div class="camp-dashboard" @if ($showRegistrations) wire:poll.60s @endif>
        <section class="dashboard-camp-banner" aria-label="Acampamento">
            <p><x-heroicon-o-map-pin /> Navegantes, SC</p>
            <h2>{{ config('acampamento.edicao') }} Acampamento de Família</h2>
            <span><x-heroicon-o-calendar-days /> {{ config('acampamento.datas') }}</span>
        </section>
        @if ($showRegistrations)
            <section aria-labelledby="dashboard-summary">
                <header class="dashboard-summary-header">
                    <h2 id="dashboard-summary">Resumo das inscrições</h2>
                    <a href="{{ \App\Filament\Resources\CampistaResource::getUrl('index') }}">Ver inscrições <x-heroicon-m-arrow-right /></a>
                </header>
                <div class="dashboard-counts">
                    <article class="dashboard-count dashboard-count-total">
                        <h3><x-heroicon-o-user-group /> Total de inscrições</h3><strong>{{ $total }}</strong>
                    </article>
                    @foreach ($statuses as $status)
                        <article class="dashboard-count" style="--category-color: {{ $status['color'] }}">
                            <h3><x-dynamic-component :component="'heroicon-o-'.$status['icon']" /> {{ $status['label'] }}</h3>
                            <strong>{{ $status['count'] }}</strong>
                        </article>
                    @endforeach
                </div>
            </section>
            @include('filament.pages.partials.participant-profile')
        @endif
        {{ $this->content }}
    </div>
</x-filament-panels::page>
