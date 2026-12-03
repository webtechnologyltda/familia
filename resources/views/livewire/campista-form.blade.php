<div>
    @if ($settings['liberacao_inscricoes_status'] === 0)
        @if ($comprado)
            <div class="camp-notice" role="status">
                <h3>{{ $espera ? 'Família cadastrada na lista de espera' : 'Inscrição da família recebida' }}</h3>
                <p>{{ $espera ? 'Aguarde a confirmação da vaga antes de pagar. A equipe entrará em contato quando houver vagas para toda a família.' : 'Siga as instruções de pagamento para confirmar a inscrição.' }}</p>
                @unless ($espera)<a class="camp-textlink" href="#pagamento">Ver informações de pagamento</a>@endunless
                <button class="camp-secondary" type="button" wire:click="compraNovaPassagem">Inscrever outra família</button>
            </div>
        @else
            <form wire:submit="submitForm">
                {{ $this->form }}
            </form>
        @endif
    @elseif ($settings['liberacao_inscricoes_status'] === 1)
        <div class="camp-notice">{!! str($settings['liberacao_inscricoes_bloco'])->sanitizeHtml() !!}</div>
    @else
        <div class="camp-notice"><h3>Inscrições encerradas</h3><p>Prontos, aventureiros? 🌲</p></div>
    @endif
    <x-filament-actions::modals />
</div>
