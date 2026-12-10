@php
    use App\Enums\LiberacaoInscricoesStatusEnum;

    $edition = config('acampamento.edicao');
    $siteName = 'Acampamento de Família';
    $canonical = $workTeam ? null : \App\Support\CampPublicUrls::registration(app(\App\Support\RegistrationAccessGuard::class), $settings);
    $description = 'Inscrições e informações para o '.$edition.' Acampamento de Família, em Navegantes, SC. Confira datas, valores e orientações para participar.';
    $pageTitle = $workTeam ? 'Inscrição da equipe de trabalho · '.$siteName : $edition.' '.$siteName;
    $campistaRegistrationClosed = ! $workTeam && $registrationStatus !== LiberacaoInscricoesStatusEnum::LIBERADO;
    $showRegistrationState = $campistaRegistrationClosed && ! isset($waiting);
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
    <x-camp-seo :title="$pageTitle" :description="$description" :canonical="$canonical" />
    <link rel="icon" href="{{ asset('img/camp-shield.png') }}" type="image/png">
    @filamentStyles
    <link rel="stylesheet" href="{{ asset('css/filament/filament/app.css') }}">
    @livewireStyles
    @vite(['resources/css/camp-site.css', 'resources/js/camp-site.js'])
</head>
<body class="camp-site">
<x-impersonate::banner />
@php($registrationId = $workTeam ? 'registration-work-group' : 'registration')
@include('components.camp-art')
@include('components.camp-header', ['navigationBase' => ''])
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
            <h1>{{ $edition }} Acampamento<br>de Família</h1>
            <p class="camp-date"><x-heroicon-o-calendar-days />{{ config('acampamento.datas') }}</p>
            <p class="camp-place"><x-heroicon-o-map-pin />Navegantes, SC</p>
            <a class="camp-button" href="#formulario">
                {{ $workTeam ? 'Inscrever-se para trabalhar' : ($campistaRegistrationClosed ? 'Ver situação das inscrições' : 'Inscrever minha família') }}
                <span aria-hidden="true">→</span>
            </a>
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
    <section id="sagrada-familia" class="camp-wrap camp-story">
        <div class="camp-story-photo"><img src="{{ asset('img/camp-holy-family.webp') }}" alt="Sagrada Família de Nazaré" width="1100" height="595" loading="lazy"></div>
        <div><p class="camp-kicker">Modelo para as famílias</p><h2>Sagrada Família de Nazaré</h2>
            <p class="camp-devotion">Assim como em Nazaré, cada lar é chamado a ser uma igreja doméstica, lugar de amor, oração e entrega a Deus. Diante dos desafios do dia a dia, renovamos nossa escolha de caminhar juntos na fé e na unidade.</p>
            <blockquote>“Porém, eu e minha casa serviremos ao Senhor.” <cite>Josué 24, 15</cite></blockquote>
        </div>
    </section>
    <section id="{{ $registrationId }}" class="camp-registration">
        <div class="camp-register-head" id="formulario" tabindex="-1"><div class="camp-wrap">
            <div><p class="camp-kicker">{{ $edition }} Acampamento de Família</p><h2>Inscrição {{ $workTeam ? 'da equipe' : 'da família' }}</h2></div>
            @include('components.camp-landscape')
        </div></div>
        <div @class(['camp-wrap', 'camp-register-grid', 'camp-register-grid-unavailable' => $showRegistrationState])>
            <div class="camp-form">
                @if (isset($waiting))
                    <div class="camp-notice">
                        <h3>{{ $waiting ? 'Sua família está na lista de espera' : 'Inscrição recebida!' }}</h3>
                        <p>Você já enviou a inscrição {{ $workTeam ? 'da equipe' : 'da família' }} neste navegador.</p>
                        <a class="camp-button" href="{{ route('inscricao.confirmacao', ['tipo' => $workTeam ? 'equipe' : 'familia']) }}">Ver confirmação</a>
                    </div>
                @elseif ($workTeam)
                    @livewire('equipe-trabalho-form')
                @elseif ($showRegistrationState)
                    @include('components.camp-registration-unavailable')
                @else
                    @livewire('campista-form')
                @endif
            </div>
            @if (! ($waiting ?? false) && ! $showRegistrationState)
                @include('components.camp-payment')
            @endif
        </div>
    </section>
</main>
@include('components.camp-footer')
@if ($canonical)
    <x-camp-cookie-preferences />
@endif
@livewire('notifications')
@filamentScripts(['filament/support', 'filament/actions', 'filament/forms', 'filament/notifications', 'filament/schemas'])
@livewireScripts
</body>
</html>
