<a class="camp-skip" href="#conteudo">Ir para o conteúdo</a>
<header class="camp-header">
    <div class="camp-wrap">
        <a class="camp-brand" href="{{ route('welcome') }}">
            <img src="{{ asset('img/camp-shield.png') }}" width="323" height="400" alt="">
            Acampamento de Família
        </a>
        @php($navigation = ['#acampamento' => 'O acampamento', '#sagrada-familia' => 'Sagrada Família', '#formulario' => 'Inscrição'])
        <nav class="camp-navigation" aria-label="Navegação principal">
            @foreach ($navigation as $href => $label)<a href="{{ $navigationBase.$href }}">{{ $label }}</a>@endforeach
        </nav>
        <details class="camp-mobile-menu">
            <summary aria-label="Menu principal"><x-heroicon-o-bars-3 aria-hidden="true" /></summary>
            <nav aria-label="Navegação no celular">
                @foreach ($navigation as $href => $label)<a href="{{ $navigationBase.$href }}">{{ $label }}</a>@endforeach
            </nav>
        </details>
    </div>
</header>
