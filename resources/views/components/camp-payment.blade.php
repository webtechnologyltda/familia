@php
    $phone = preg_replace('/\D/', '', $settings->telefone_atendente ?? '');
    $whatsapp = strlen($phone) <= 11 ? '55'.$phone : $phone;
@endphp
<aside id="pagamento" class="camp-payment" x-data="{ expanded: false, qr: false }" @hashchange.window="if (location.hash === '#pagamento') expanded = true" x-init="expanded = location.hash === '#pagamento'">
    <h3>Pagamento</h3>
    @if ($workTeam)
        <p>Equipe interna <strong>R$ {{ number_format($settings->valor_equipe_interna / 100, 2, ',', '.') }}</strong></p>
        <p>Equipe externa <strong>R$ {{ number_format($settings->valor_equipe_externa / 100, 2, ',', '.') }}</strong></p>
    @else
        <p class="camp-price"><strong>R$ {{ number_format($settings->valor_acampamento / 100, 2, ',', '.') }}</strong> por pessoa</p>
    @endif
    <button type="button" class="payment-toggle" @click="expanded = !expanded" :aria-expanded="expanded" aria-controls="payment-details" aria-label="Detalhes do pagamento"><x-heroicon-o-chevron-down /></button>
    <div id="payment-details" class="payment-details" :class="{ 'is-open': expanded }"><div>
        <p>Faça um único Pix com o valor total da família.</p>
        @if (filled($settings->pix_copia_cola))
            <div class="payment-actions">
                <button type="button" class="camp-secondary solid" @click="qr = !qr" :aria-expanded="qr" aria-controls="pix-qr" data-show-qr x-text="qr ? 'Ocultar QR Code' : 'Exibir QR Code'">Exibir QR Code</button>
                <button type="button" class="camp-secondary" data-copy-pix>Copiar código Pix</button>
            </div>
            <div id="pix-qr" x-show="qr" x-cloak><canvas class="camp-qr" aria-label="QR Code para pagamento via Pix"></canvas></div>
            <textarea id="pix-code" aria-label="Pix copia e cola" readonly hidden>{{ $settings->pix_copia_cola }}</textarea>
            <p role="status" data-copy-feedback></p>
        @endif
        <div class="payment-row"><x-heroicon-o-chat-bubble-oval-left-ellipsis /><div>Envie o comprovante ao atendente.
            @if ($phone !== '')<a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">Falar com um atendente ↗</a>@endif
        </div></div>
        <div class="payment-row"><x-heroicon-o-document-text /><div>Leve o termo assinado no dia.
            <a href="{{ route('pdf.show', ['filename' => $workTeam ? 'termo_equipe.pdf' : 'termo.pdf']) }}" download>Baixar termo de responsabilidade ↓</a>
        </div></div>
        @unless ($workTeam)<p class="camp-fine">Está na lista de espera? Aguarde a confirmação da vaga antes de pagar.</p>@endunless
        @if (filled($settings->dados_bancarios))
            <details class="camp-bank"><summary>Dados bancários</summary><p>{{ $settings->dados_bancarios }}</p></details>
        @endif
    </div></div>
</aside>
