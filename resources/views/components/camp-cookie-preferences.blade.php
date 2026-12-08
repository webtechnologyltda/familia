@vite('resources/js/camp-cookies.js')
<section id="cookie-preferences" class="camp-cookie-panel" data-cookie-panel data-analytics-id="{{ app()->isProduction() ? config('acampamento.analytics_id') : '' }}" aria-labelledby="cookie-title" hidden>
    <h2 id="cookie-title" tabindex="-1">Preferências de cookies</h2>
    <p>Usamos cookies essenciais para a inscrição. Com sua permissão, usamos o Google Analytics para medir visitas. Você pode mudar sua escolha a qualquer momento.</p>
    <a href="{{ route('politica-privacidade') }}">Política de privacidade</a>
    <div class="camp-cookie-actions">
        <button type="button" class="camp-secondary" data-cookie-choice="essential">Somente essenciais</button>
        <button type="button" class="camp-secondary" data-cookie-choice="analytics">Aceitar estatísticas</button>
    </div>
</section>
