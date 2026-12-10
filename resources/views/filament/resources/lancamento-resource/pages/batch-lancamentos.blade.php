<x-filament-panels::page>
    <form wire:submit="createBatch" class="space-y-6">
        {{ $this->form }}
        <x-filament::button type="submit" color="success" wire:loading.attr="disabled">Registrar lote</x-filament::button>
    </form>
</x-filament-panels::page>
