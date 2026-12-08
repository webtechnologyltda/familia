@props(['title', 'description' => null, 'canonical' => null])

<title>{{ $title }}</title>
@if (! $canonical || ! app()->isProduction())
    <meta name="robots" content="noindex, nofollow">
@endif
@if ($canonical)
    @php($shareImage = rtrim(config('app.url'), '/').'/img/camp-family.webp')
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="Acampamento de Família">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:image:width" content="1902">
    <meta property="og:image:height" content="827">
    <meta property="og:image:alt" content="Família montando uma barraca em conjunto">
    <meta name="twitter:card" content="summary_large_image">
@endif
