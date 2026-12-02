<x-filament-panels::page>
    <div class="print:hidden">
        <label for="report">Relatório</label>
        <select id="report" wire:model.live="report">
            @foreach ($reports as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
        <x-filament::button onclick="window.print()">Imprimir ou salvar PDF</x-filament::button>
    </div>
    <h2>{{ $reports[$report] }}</h2>
    <x-filament::button wire:click="export">Gerar arquivo</x-filament::button>
    @include('reports.families')
</x-filament-panels::page>
