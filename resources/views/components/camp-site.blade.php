@php
    $edition = config('acampamento.edicao');
    $siteName = 'Acampamento de Famílias';
    $pageTitle = $workTeam ? 'Inscrição da equipe de trabalho · '.$siteName : $edition.' '.$siteName;
@endphp
<!DOCTYPE html>
<html lang="pt-BR" data-type="place">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="place">
    <meta name="site-kind" content="other">
    <meta name="page-kind" content="place">
    <meta name="theme-color" content="#f8f5ec">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="Inscrições, orientações de pagamento e contato do Acampamento de Famílias da Paróquia São Domingos de Gusmão e Nossa Senhora do Carmo, em Navegantes.">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="Inscrições e orientações da Paróquia São Domingos de Gusmão e Nossa Senhora do Carmo, em Navegantes.">
    <meta property="og:image" content="{{ asset('img/camp-family.webp') }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('img/familia_light.png') }}">
    @filamentStyles
    <link rel="stylesheet" href="{{ asset('css/filament/filament/app.css') }}">
    @livewireStyles
    @vite(['resources/css/camp-site.css', 'resources/js/camp-site.js'])
</head>
<body class="camp-site">
@php($registrationId = $workTeam ? 'registration-work-group' : 'registration')
@include('components.camp-art')
<a class="camp-skip" href="#conteudo">Ir para o conteúdo</a>
<header class="camp-header">
    <div class="camp-wrap">
        <a class="camp-brand" href="{{ route('welcome') }}">
            <img src="{{ asset('img/camp-brand.svg') }}" width="93" height="62" alt="">
            {{ $siteName }}
        </a>
        @php($navigation = ['#acampamento' => 'O acampamento', '#mae-dos-campistas' => 'Mãe dos campistas', '#formulario' => 'Inscrição'])
        <nav class="camp-navigation" aria-label="Navegação principal">
            @foreach ($navigation as $href => $label)<a href="{{ $href }}">{{ $label }}</a>@endforeach
        </nav>
        <details class="camp-mobile-menu">
            <summary aria-label="Menu principal"><x-heroicon-o-bars-3 aria-hidden="true" /></summary>
            <nav aria-label="Navegação no celular">
                @foreach ($navigation as $href => $label)<a href="{{ $href }}">{{ $label }}</a>@endforeach
            </nav>
        </details>
    </div>
</header>
<main id="conteudo">
    <section class="camp-hero" id="acampamento">
        <div class="camp-hero-photos">
            <picture>
                <source media="(max-width: 699px)" srcset="{{ asset('img/camp-family-mobile.webp') }}">
                <img src="{{ asset('img/camp-family.webp') }}" width="1902" height="827" fetchpriority="high" alt="Família montando uma barraca em conjunto">
            </picture>
            <template>
                @foreach ([
                    'oracao' => 'Família reunida em oração com um terço',
                    'leitura' => 'Mãe e filho lendo a Bíblia juntos',
                    'flores' => 'Menina com o pai colocando flores diante de Nossa Senhora',
                    'abraco' => 'Avó e neta se abraçando no acampamento',
                    'cuidado' => 'Rapaz ajudando uma menina a amarrar o tênis',
                    'escapulario' => 'Avó mostrando um escapulário à neta',
                    'conversa' => 'Casal conversando à beira do lago',
                    'missa' => 'Família participando de uma missa ao ar livre',
                    'partilha' => 'Avô servindo água ao neto',
                    'uniao' => 'Gerações de uma família de mãos dadas',
                ] as $photo => $description)
                    <picture>
                        <source media="(max-width: 699px)" srcset="{{ asset("img/camp-slides/{$photo}-mobile.webp") }}">
                        <img src="{{ asset("img/camp-slides/{$photo}.webp") }}" alt="{{ $description }}" decoding="async">
                    </picture>
                @endforeach
            </template>
        </div>
        <div class="camp-wrap camp-hero-copy">
            <p class="camp-kicker">Navegantes · Santa Catarina</p>
            <h1>{{ $edition }} Acampamento<br>de Famílias</h1>
            <p class="camp-date"><x-heroicon-o-calendar-days />{{ config('acampamento.datas') }}</p>
            <p class="camp-place"><x-heroicon-o-map-pin />Navegantes, SC</p>
            <a class="camp-button" href="#formulario">{{ $workTeam ? 'Inscrever-se para trabalhar' : 'Inscrever minha família' }} <span aria-hidden="true">→</span></a>
        </div>
        <svg class="hero-sun" viewBox="0 0 80 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2.4">
            <path d="M15 44a27 27 0 0 1 50 0"/>
            <g class="sun-rays"><path d="m3 23 9 5"/><path d="m18 8 6 10"/><path d="M40 2v12"/><path d="m62 8-6 10"/><path d="m77 23-9 5"/></g>
        </svg>
        <svg class="hero-trail" viewBox="0 0 350 110" aria-hidden="true" fill="none">
            <defs><path id="hero-route" d="M1 106C91 5 166 129 255 53Q303 10 355 5"/>
                <mask id="hero-reveal"><use class="camp-mask" href="#hero-route"/></mask></defs>
            <use href="#hero-route" class="trail-dots" mask="url(#hero-reveal)"/>
        </svg>
    </section>
    <section id="mae-dos-campistas" class="camp-wrap camp-story">
        <div class="camp-story-photo"><img src="{{ asset('img/camp-mary.webp') }}" alt="Nossa Senhora do Carmo com o Menino Jesus" width="614" height="370" loading="lazy"></div>
        <div><p class="camp-kicker">Mãe dos campistas</p><h2>Nossa Senhora do Carmo</h2>
            <p class="camp-devotion">Assim como no Monte Carmelo, cada desafio vivido é uma oportunidade de encontro com Deus, buscando a radicalidade espiritual e a coragem. Sob seu manto, encontramos força para vencer tanto os desafios físicos quanto os espirituais.</p>
            <blockquote>“O escapulário significa pertencer a Maria e estar sob sua proteção constante. Nossa Senhora do Carmo, rogai por nós!” <cite>Papa João Paulo II</cite></blockquote>
        </div>
    </section>
    <section id="{{ $registrationId }}" class="camp-registration">
        <div class="camp-register-head" id="formulario" tabindex="-1"><div class="camp-wrap">
            <div><p class="camp-kicker">{{ $edition }} Acampamento de Famílias</p><h2>Inscrição {{ $workTeam ? 'da equipe' : 'da família' }}</h2></div>
            <svg viewBox="0 0 410 118" aria-hidden="true" fill="none">
                <use href="#camp-sun" transform="translate(309,0) scale(.85)"/>
                <use href="#camp-pine" transform="translate(109,26) scale(1.25)"/><use href="#camp-pine" transform="translate(145,48) scale(.72)"/>
                <use href="#camp-tent" transform="translate(226,30) scale(1.25)"/>
                <path d="M1 89Q62 69 110 77T225 81M330 81q38-10 80 0" stroke="currentColor" stroke-width="1.8"/>
                <defs><path id="registration-route" d="M36 118C99 75 160 133 215 102Q238 89 258 82"/>
                    <mask id="registration-reveal"><use class="camp-mask" href="#registration-route"/></mask></defs>
                <use href="#registration-route" class="trail-dots" mask="url(#registration-reveal)"/>
            </svg>
        </div></div>
        <div class="camp-wrap camp-register-grid">
            <div class="camp-form">
                @if ($workTeam)
                    @livewire('equipe-trabalho-form')
                @else
                    @livewire('campista-form')
                @endif
            </div>
            @include('components.camp-payment')
        </div>
    </section>
</main>
<footer class="camp-footer"><div class="camp-wrap">
    <div><strong>Paróquia São Domingos de Gusmão e Nossa Senhora do Carmo</strong>
        <address>Endereço da paróquia · <a href="https://www.google.com/maps/search/?api=1&amp;query=Par%C3%B3quia+S%C3%A3o+Domingos+de+Gusm%C3%A3o+Navegantes">R. José Francisco Laurindo, 944 · São Domingos · Navegantes, SC · 88370-603</a></address>
        <a href="tel:+554733428987">(47) 3342-8987</a> · <a href="mailto:paroquiasaodomingos.carmo@gmail.com">paroquiasaodomingos.carmo@gmail.com</a>
    </div>
    <a href="{{ route('politica-privacidade') }}">Política de privacidade</a>
    <span class="camp-credit">Desenvolvido por <a href="https://webtechnology.com.br">Web Technology</a></span>
</div></footer>
@livewire('notifications')
@filamentScripts(['filament/support', 'filament/actions', 'filament/forms', 'filament/notifications', 'filament/schemas'])
@livewireScripts
</body>
</html>
