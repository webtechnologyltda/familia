<a class="camp-skip" href="#conteudo">Ir para o conteúdo</a>
<header class="camp-header">
    <div class="camp-wrap">
        <a class="camp-brand" href="{{ route('welcome') }}">
            <img src="{{ asset('img/camp-brand.svg') }}" width="93" height="62" alt="">
            Acampamento de Famílias
        </a>
        @php($navigation = ['#acampamento' => 'O acampamento', '#mae-dos-campistas' => 'Mãe dos campistas', '#formulario' => 'Inscrição'])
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
