@use('Filament\Support\Enums\IconSize')
@use('Filament\Support\Icons\Heroicon')

<x-filament-widgets::widget class="registration-origins fi-wi-chart">
    <div
        x-load
        x-load-src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/registration-origins.js') }}"
        x-data="registrationOrigins"
        data-boundaries="{{ asset('maps/brazil-states.geojson') }}"
        data-municipalities="{{ asset('maps/santa-catarina-municipalities.geojson') }}"
        data-origins="{{ json_encode($points, JSON_THROW_ON_ERROR) }}"
        wire:poll.{{ $this->getPollingInterval() }}="updateOptions"
    >
        <x-filament::section :heading="$this->getHeading()">
            <x-slot name="afterHeader">
                <div class="registration-origins-toggle" role="group" aria-label="Visualização das inscrições por cidade">
                    <button type="button" aria-pressed="true" :aria-pressed="view === 'chart'" @click="show('chart')">
                        <x-filament::icon :icon="Heroicon::OutlinedChartBar" :size="IconSize::Small" aria-hidden="true" />
                        Gráfico
                    </button>
                    <button type="button" aria-pressed="false" :aria-pressed="view === 'map'" @click="show('map')">
                        <x-filament::icon :icon="Heroicon::OutlinedMap" :size="IconSize::Small" aria-hidden="true" />
                        Mapa
                    </button>
                </div>
            </x-slot>

            <div x-show="view === 'chart'" x-data="{ dropdownOpen: false }">
                <x-filament-apex-charts::chart
                    :chart-id="$this->getChartId()"
                    :chart-options="$this->options"
                    :content-height="$this->getContentHeight()"
                    :polling-interval="null"
                    :loading-indicator="$this->getLoadingIndicator()"
                    :dark-mode="$this->getDarkMode()"
                    :defer-loading="$this->getDeferLoading()"
                    :ready-to-load="$this->readyToLoad"
                    :extra-js-options="$this->extraJsOptions()"
                />
            </div>

            <div class="registration-origins-map" x-ref="frame" x-show="view === 'map'" x-cloak
                :class="{ 'is-expanded': expanded && fallbackFullscreen }"
                :role="expanded ? 'dialog' : 'region'"
                :aria-modal="expanded ? 'true' : null"
                aria-label="Mapa de inscrições por cidade"
                x-trap.inert.noscroll="expanded"
                @fullscreenchange="updateFullscreen()"
                @keydown.escape="if (expanded && fallbackFullscreen) { $event.stopPropagation(); toggleFullscreen() }"
            >
                <div class="registration-origins-toolbar">
                    <div class="registration-origins-extent" role="group" aria-label="Enquadramento do mapa">
                        <button type="button" @click="fit('sc')" :disabled="!ready">Santa Catarina</button>
                        <button type="button" @click="fit('br')" :disabled="!ready">Brasil</button>
                    </div>
                    <button type="button" class="registration-origins-fullscreen" @click="toggleFullscreen()"
                        :aria-label="expanded ? 'Sair da tela cheia' : 'Abrir mapa em tela cheia'"
                        :title="expanded ? 'Sair da tela cheia' : 'Abrir mapa em tela cheia'"
                    >
                        <x-filament::icon :icon="Heroicon::OutlinedArrowsPointingOut" :size="IconSize::Small" x-show="!expanded" aria-hidden="true" />
                        <x-filament::icon :icon="Heroicon::OutlinedArrowsPointingIn" :size="IconSize::Small" x-show="expanded" aria-hidden="true" />
                    </button>
                </div>

                <div class="registration-origins-viewport">
                    <div x-ref="map" wire:ignore class="registration-origins-canvas" aria-label="Mapa interativo do Brasil"
                        @wheel="zoomWithWheel($event)"></div>
                    <p x-show="!ready && !error" class="registration-origins-status" role="status">Carregando mapa…</p>
                    <div x-show="error" class="registration-origins-status">
                        <p role="status">Não foi possível carregar o mapa.</p>
                        <button type="button" @click="loadMap()">Tentar novamente</button>
                    </div>
                </div>

                <div class="registration-origins-caption">
                    @if ($points)
                        <span class="registration-origins-legend">Mais inscrições, círculo maior</span>
                    @else
                        <span>Nenhuma inscrição com município localizado.</span>
                    @endif
                    <span>
                        <a href="https://www.naturalearthdata.com/about/terms-of-use/" target="_blank" rel="noopener noreferrer">Natural Earth</a>
                        <span aria-hidden="true"> · </span>
                        <a href="https://www.ibge.gov.br/geociencias/organizacao-do-territorio/malhas-territoriais/15774-malhas.html" target="_blank" rel="noopener noreferrer">IBGE</a>
                    </span>
                </div>
                @if ($unmapped > 0)
                    <p class="registration-origins-unmapped">
                        {{ number_format($unmapped, 0, ',', '.') }}
                        {{ $unmapped === 1 ? 'inscrição sem município localizado. Consulte no gráfico.' : 'inscrições sem município localizado. Consulte no gráfico.' }}
                    </p>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
