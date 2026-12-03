<div>
    @if ($settings['liberacao_inscricoes_equipe_trabalho_status'] === 0)
        @if ($inscrito)
            <div class="camp-notice" role="status">
                <h3>Agradecemos a sua inscrição!</h3>
                <p>Muito obrigado, sua participação não somente ajudará o Acampamento de Famílias, como marcará a vida dos nossos campistas!</p>
                <p>Deus abençoe pelo seu sim!</p>
                <a class="camp-textlink" href="#pagamento">Ver informações de pagamento</a>
                <button type="button" wire:click="realizarNovaInscricao" class="camp-secondary">Nova inscrição</button>
            </div>
        @else
            <form wire:submit="submitForm">
                {{ $this->form }}
            </form>
        @endif
    @elseif ($settings['liberacao_inscricoes_equipe_trabalho_status'] === 1)
        <div class="camp-notice"><h3>Computando inscrições...</h3></div>
    @else
        <div class="camp-notice"><h3>Inscrições para a equipe de trabalho encerradas!</h3></div>
    @endif
    <x-filament-actions::modals />
</div>
