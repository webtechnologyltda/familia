<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Acampamento de Família</title>
    <style>
        @font-face { font-family: CampDisplay; src: url(data:font/woff2;base64,{{ base64_encode(file_get_contents(resource_path('fonts/bricolage-grotesque.woff2'))) }}) format('woff2'); font-weight: 100 900; }
        @font-face { font-family: CampText; src: url(data:font/woff2;base64,{{ base64_encode(file_get_contents(resource_path('fonts/dm-sans.woff2'))) }}) format('woff2'); font-weight: 100 900; }
        :root { --pine:#173d32; --ink:#243c34; --muted:#53685e; --rule:#d6ded6; --sage:#edf2eb; --paper:#faf8f1; --clay:#bc5d30; }
        * { box-sizing:border-box; }
        body { margin:0; background:#edf0ed; color:var(--ink); font: 15px/1.45 CampText, sans-serif; }
        main, nav { max-width:210mm; margin:auto; }
        nav { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:1rem; }
        nav a { color:var(--pine); } button { font:inherit; border:0; border-radius:.5rem; padding:.65rem 1rem; background:var(--pine); color:white; cursor:pointer; }
        main { padding:clamp(16px,4vw,42px); background:white; }
        .mast { display:flex; align-items:center; gap:12px; padding-bottom:12px; border-bottom:2px solid var(--pine); }
        .mast img { width:50px; } .mast strong { display:block; font:750 1.15em CampDisplay,sans-serif; }
        .mast small, .meta, .sub { color:var(--muted); } .mast small { display:block; }
        .heading { position:relative; isolation:isolate; overflow:hidden; margin:16px 0 0; background:var(--paper); border-radius:8px; border-left:4px solid var(--clay); }
        .heading img { position:absolute; right:0; top:0; width:38%; height:100%; object-fit:cover; object-position:right center; mask-image:linear-gradient(to right, transparent, black 35%); z-index:-1; }
        .heading div { padding:19px 16px; max-width:67%; }
        .location, dt { font-size:.78em; font-weight:700; }
        .location { text-transform:uppercase; letter-spacing:.1em; color:var(--muted); }
        h1,h2,h3,dd,.balance strong { font-family:CampDisplay,sans-serif; color:var(--pine); }
        h1 { font-size:2.25em; line-height:1.05; letter-spacing:-.035em; margin:.25em 0 0; }
        .meta { margin:9px 0 20px; font-size:.86em; }
        table { border-collapse:collapse; width:100%; font-variant-numeric:tabular-nums; }
        th,td { padding:.55em .65em; text-align:left; border-bottom:1px solid var(--rule); overflow-wrap:anywhere; vertical-align:top; }
        th { background:var(--sage); color:var(--pine); font-size:.86em; border-top:1px solid var(--rule); }
        tbody tr:nth-child(even) { background:#f8faf7; }
        .numeric td:not(:first-child), .numeric th:not(:first-child) { text-align:right; }
        h3 { margin:0; font-size:1.22em; } p { margin:.25em 0; }
        .family { margin:0 0 15px; }
        .family-heading { border-left:3px solid var(--clay); padding:2px 10px; margin-bottom:6px; }
        .sub { font-size:.88em; }
        .metrics { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin:0; }
        .metrics div,.balance { padding:12px 16px; background:var(--sage); border-top:2px solid var(--pine); }
        dd,.balance strong { display:block; margin:0; font-size:2em; font-weight:750; }
        .balance { margin-bottom:14px; } .empty { padding:12px; background:var(--paper); }
        @media (max-width:520px) { body { font-size:13px; } h1 { font-size:1.65em; } td,th { padding:.45em .35em; } }
        @page {
            size:A4; margin:14mm 15mm 17mm;
            @bottom-left { content:"Acampamento de Família  ·  {{ $title }}"; font:8pt sans-serif; color:#53685e; }
            @bottom-right { content:counter(page) " / " counter(pages); font:8pt sans-serif; color:#53685e; }
        }
        @media print {
            * { print-color-adjust:exact; -webkit-print-color-adjust:exact; }
            body { background:white; font-size:10pt; }
            main { padding:0; max-width:none; } nav { display:none; }
            thead { display:table-header-group; }
            tr,.metrics div,.balance { break-inside:avoid; }
            h3,.family-heading,thead { break-after:avoid; }
            .family { break-inside:avoid; }
            .tribe { margin-bottom:12px; }
        }
    </style>
</head>
<body>
    <nav aria-label="Ações do relatório">
        <a href="{{ \App\Filament\Pages\FamilyReports::getUrl(['report' => $report] + $returnFilters, panel: 'admin') }}">Voltar aos relatórios</a>
        @if ($canPrint)
            <button type="button" onclick="window.print()">Imprimir / salvar PDF</button>
        @endif
    </nav>
    <main>
        <header>
            <div class="mast">
                <img alt="" src="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(public_path('img/camp-brand.svg'))) }}">
                <div><strong>{{ config('acampamento.edicao') }} Acampamento de Família</strong><small>Paróquia São Domingos de Gusmão e Nossa Senhora do Carmo</small></div>
            </div>
            <div class="heading">
                <img alt="" src="data:image/webp;base64,{{ base64_encode(file_get_contents(public_path('img/dashboard-acampamento.webp'))) }}">
                <div><span class="location">Navegantes · SC</span><h1>{{ $title }}</h1></div>
            </div>
            <p class="meta">Emitido em {{ now()->format('d/m/Y') }} às {{ now()->format('H:i') }} @if ($filterLabels) · {{ implode(' · ', $filterLabels) }} @endif</p>
        </header>
        @include('reports.families')
    </main>
</body>
</html>
