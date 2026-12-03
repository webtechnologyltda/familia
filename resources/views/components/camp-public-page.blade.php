@props(['title', 'status' => null, 'showBanner' => true])
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173d32">
    <title>{{ $status ? $status.' · ' : '' }}{{ $title }} · Acampamento de Famílias</title>
    <link rel="icon" href="{{ asset('img/camp-brand.svg') }}" type="image/svg+xml">
    @if ($status)
        <meta name="robots" content="noindex">
    @else
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-W7WHMPQ4CM"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'G-W7WHMPQ4CM');
        </script>
    @endif
    @if (! $status || is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
        @vite('resources/css/camp-site.css')
    @endif
</head>
<body {{ $attributes->class(['camp-site', 'camp-public-page']) }}>
    @include('components.camp-art')
    @include('components.camp-header', ['navigationBase' => route('welcome')])
    <main id="conteudo">
        @if ($showBanner)
            <header class="camp-register-head camp-page-banner">
                <div class="camp-wrap">
                    <div>
                        <p class="camp-kicker">{{ $status ? 'Erro '.$status : 'Inscrição' }}</p>
                        <h1>{{ $title }}</h1>
                    </div>
                    @include('components.camp-landscape')
                </div>
            </header>
        @endif
        <div class="camp-wrap">{{ $slot }}</div>
    </main>
    @include('components.camp-footer')
</body>
</html>
