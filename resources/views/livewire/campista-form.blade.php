<div>
    @if ($settings['liberacao_inscricoes_status'] === 0)
        <form wire:submit="submitForm">
            {{ $this->form }}
        </form>
    @elseif ($settings['liberacao_inscricoes_status'] === 1)
        <div class="camp-notice">{!! str($settings['liberacao_inscricoes_bloco'])->sanitizeHtml() !!}</div>
    @else
        <div class="camp-notice"><h3>Inscrições encerradas</h3><p>Prontos, aventureiros? 🌲</p></div>
    @endif
    <x-filament-actions::modals />
</div>
