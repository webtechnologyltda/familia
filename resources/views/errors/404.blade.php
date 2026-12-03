<x-camp-public-page title="Página não encontrada" :status="404" :show-banner="false" class="camp-not-found">
    <div class="camp-not-found-grid">
        <div class="camp-not-found-copy">
            <p class="camp-kicker">Erro 404</p>
            <h1>Página não encontrada</h1>
            <p class="camp-not-found-description">Confira o endereço ou volte ao início para encontrar as informações do acampamento.</p>
            <div class="camp-not-found-actions">
                <a class="camp-button" href="{{ route('welcome') }}"><span aria-hidden="true">←</span> Voltar ao início</a>
                <a href="{{ route('campista') }}#formulario">Ir para a inscrição <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <img class="camp-not-found-map" src="{{ asset('img/errors/mapa-acampamento.webp') }}" width="907" height="680" alt="">
    </div>
</x-camp-public-page>
