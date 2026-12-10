<div>
    @if ($registrationStatus === \App\Enums\LiberacaoInscricoesStatusEnum::LIBERADO)
        <form wire:submit="submitForm">
            {{ $this->form }}
        </form>
    @else
        @include('components.camp-registration-unavailable')
    @endif
    <x-filament-actions::modals />
</div>
