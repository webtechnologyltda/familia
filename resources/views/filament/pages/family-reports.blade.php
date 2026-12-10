<x-filament-panels::page>
    <x-filament::section heading="Central de relatórios">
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
                <x-filament::button tag="a" :href="route('admin.reports.preview', ['type' => $selected] + $filters)" :icon="$canPrintPreview ? 'heroicon-o-printer' : 'heroicon-o-eye'" color="blue">
                    {{ $canPrintPreview ? 'Abrir prévia e imprimir' : 'Consultar prévia' }}
                </x-filament::button>
                {{ $this->generateReportAction }}
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
