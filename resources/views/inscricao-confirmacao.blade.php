@php
    $title = $waiting ? 'Sua família está na lista de espera' : ($workTeam ? 'Recebemos sua inscrição para a equipe!' : 'Recebemos a inscrição da sua família!');
    $phone = preg_replace('/\D/', '', $settings->telefone_atendente ?? '');
    $whatsapp = strlen($phone) <= 11 ? '55'.$phone : $phone;
@endphp
<x-camp-public-page :title="$title" :show-banner="false" class="camp-confirmation">
    <section class="confirmation-hero">
        <picture>
            <source media="(max-width: 699px)" srcset="{{ asset('img/camp-confirmacao-mobile.webp') }}" width="828" height="352">
            <img src="{{ asset('img/camp-confirmacao-desktop.webp') }}" width="870" height="335" alt="">
        </picture>
        <div class="confirmation-copy">
            <p class="camp-kicker"><span aria-hidden="true">✓</span> {{ config('acampamento.edicao') }} Acampamento de Famílias</p>
            <h1>{{ $title }}</h1>
            <p>{{ $waiting ? 'Aguarde a confirmação da vaga antes de pagar. A equipe entrará em contato quando houver vagas para toda a família.' : 'Para confirmar a participação, faça o pagamento e envie o comprovante à equipe.' }}</p>
        </div>
    </section>
    @unless ($waiting)
        <h2 class="confirmation-next">Próximos passos</h2>
        <div class="confirmation-cards">
            <section class="confirmation-card">
                <h3><x-heroicon-o-wallet /> Pagamento da inscrição</h3>
                @if ($workTeam)
                    <p>Equipe interna <strong>R$ {{ number_format($settings->valor_equipe_interna / 100, 2, ',', '.') }}</strong></p>
                    <p>Equipe externa <strong>R$ {{ number_format($settings->valor_equipe_externa / 100, 2, ',', '.') }}</strong></p>
                @else
                    <p class="confirmation-price"><strong>R$ {{ number_format($settings->valor_acampamento / 100, 2, ',', '.') }}</strong> por pessoa</p>
                @endif
                <p>Faça um único Pix com o valor total da família.</p>
                @if (filled($settings->pix_copia_cola))
                    <div class="payment-actions">
                        <button class="camp-button" type="button" data-copy-pix><x-heroicon-o-document-duplicate /> Copiar código Pix</button>
                        <button class="camp-secondary" type="button" data-show-qr aria-expanded="false" aria-controls="pix-qr"><x-heroicon-o-qr-code /><span>Ver QR Code</span></button>
                    </div>
                    <div id="pix-qr" data-confirmation-qr hidden><canvas class="camp-qr" aria-label="QR Code para pagamento via Pix"></canvas></div>
                    <textarea id="pix-code" aria-label="Pix copia e cola" readonly hidden>{{ $settings->pix_copia_cola }}</textarea>
                    <p role="status" data-copy-feedback></p>
                    @vite('resources/js/camp-pix.js')
                @endif
                @if (filled($settings->dados_bancarios))
                    <details class="camp-bank"><summary>Dados bancários</summary><p>{{ $settings->dados_bancarios }}</p></details>
                @endif
            </section>
            <section class="confirmation-card confirmation-help" aria-label="Comprovante e termo">
                <div><x-heroicon-o-chat-bubble-oval-left-ellipsis /><div>
                    <h3>Envie o comprovante</h3>
                    <p>Envie pelo WhatsApp. A equipe também pode orientar sobre outras formas de pagamento.</p>
                    @if ($phone !== '')<a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">Falar com um atendente ↗</a>@endif
                </div></div>
                <div><x-heroicon-o-document-text /><div>
                    <h3>Termo de responsabilidade</h3><p>Leve o termo assinado no dia do acampamento.</p>
                    <a href="{{ route('pdf.show', ['filename' => $workTeam ? 'termo_equipe.pdf' : 'termo.pdf']) }}" download>Baixar termo ↓</a>
                </div></div>
            </section>
        </div>
    @endunless
    <nav class="confirmation-links" aria-label="Após a inscrição">
        <a href="{{ route('welcome') }}">← Voltar ao início</a>
        <form method="POST" action="{{ route('inscricao.nova', ['tipo' => $workTeam ? 'equipe' : 'familia']) }}">
            @csrf
            <button class="camp-secondary" type="submit">{{ $workTeam ? 'Nova inscrição de equipe' : 'Inscrever outra família' }} →</button>
        </form>
    </nav>
</x-camp-public-page>
