<div>
    @if ($settings['liberacao_inscricoes_equipe_trabalho_status'] === 0)
        <form wire:submit="submitForm">
            {{ $this->form }}
        </form>
    @elseif ($settings['liberacao_inscricoes_equipe_trabalho_status'] === 1)
        <div class="camp-notice"><h3>Computando inscrições...</h3></div>
    @else
        <div class="camp-notice"><h3>Inscrições para a equipe de trabalho encerradas!</h3></div>
    @endif
    <x-filament-actions::modals />
</div>
