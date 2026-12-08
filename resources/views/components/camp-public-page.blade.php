@props(['title', 'status' => null, 'showBanner' => true, 'seoRoute' => null, 'description' => null])
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173d32">
    <x-camp-seo
        :title="($status ? $status.' · ' : '').$title.' · Acampamento de Família'"
        :description="$description"
        :canonical="$seoRoute ? \App\Support\CampPublicUrls::forRoute($seoRoute) : null"
    />
    <link rel="icon" href="{{ asset('img/camp-brand.svg') }}" type="image/svg+xml">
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
    @if ($seoRoute)
        <x-camp-cookie-preferences />
    @endif
</body>
</html>
