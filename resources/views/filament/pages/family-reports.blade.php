<x-filament-panels::page>
    <x-filament::section heading="Central de impressão" description="Escolha o modelo para consultar os dados atuais ou gerar um arquivo HTML.">
        <div class="family-report-controls">
            <div>
                <label for="report">Modelo de relatório</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="report" wire:model.live="report">
                        @foreach ($reports as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            @if ($selected->acceptsFamilyFilters())
                <div class="family-report-filters">
                    {{ $this->tribeFilter }}
                    {{ $this->attendanceFilter }}
                </div>
            @endif
            <div class="family-report-actions" wire:loading.remove wire:target="report,tribes,attendance">
                <x-filament::button tag="a" :href="route('admin.reports.preview', ['type' => $selected] + $filters)" icon="heroicon-o-printer">
                    Abrir prévia e imprimir
                </x-filament::button>
                <x-filament::button color="gray" wire:click="export" wire:loading.attr="disabled" icon="heroicon-o-arrow-down-tray">
                    Gerar arquivo
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
