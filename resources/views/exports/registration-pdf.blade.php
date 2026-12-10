<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Fichas de inscrição do Acampamento de Família</title>
    <style>
        @page { margin: 26pt 30pt 41pt; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 8.5pt/1.17 "DM Sans", "DejaVu Sans", sans-serif; color: #173d32; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        h1, h2, h3, p { margin: 0; }
        h1, h2, h3 { font-family: "Bricolage Grotesque", "DejaVu Sans", sans-serif; font-weight: bold; }
        h1, h2, h3, .value { overflow-wrap: break-word; word-wrap: break-word; }
        .new-page { page-break-before: always; }
        .brand { position: relative; min-height: 27pt; margin-bottom: 8pt; padding-left: 31pt; }
        .brand-title { display: block; font: bold 12pt "Bricolage Grotesque", "DejaVu Sans", sans-serif; }
        .brand-date { color: #496458; font-size: 8pt; }
        .brand-mark { position: absolute; left: 0; top: 0; width: 21pt; height: 26pt; }
        .type { position: absolute; right: 0; top: 2pt; font-size: 8.5pt; color: #496458; }
        .identity { position: relative; min-height: 36pt; padding: 11pt 14pt 8pt; background: #173d32; color: #f8f5ec; border-bottom: 3pt solid #ff9b67; }
        .identity.has-photo { min-height: 52pt; padding-left: 82pt; }
        .identity.has-status { padding-right: 105pt; }
        .portrait { position: absolute; left: 12pt; top: 8pt; width: 57pt; height: 57pt; border: 1pt solid #dce8dd; border-radius: 5pt; }
        .identity h1 { font-size: 21pt; line-height: 1.05; }
        .identity-meta { margin-top: 4pt; font-size: 8pt; color: #e1eae2; }
        .identity .status { position: absolute; right: 14pt; top: 14pt; font-size: 8pt; }
        .status span { display: inline-block; padding: 4pt 7pt; border-radius: 4pt; background: #ffe2cd; color: #613622; }
        .status .confirmed { background: #e0eddf; color: #173d32; }
        .status .waiting { background: #e3ebf5; color: #244662; }
        .status .cancelled { background: #f5e0db; color: #742d2a; }
        .section-title { font-size: 12pt; margin: 10pt 0 4pt; }
        .family { background: #f8f5ec; border: 1pt solid #dbd4c6; }
        .family td { padding: 4pt 7pt; vertical-align: top; font-size: 8.5pt; line-height: 10pt; }
        .family tr + tr { border-top: .5pt solid #dbd4c6; }
        .label { display: block; margin-bottom: 1pt; color: #496458; font-size: 7pt; line-height: 1.1; }
        .value { white-space: pre-wrap; }
        .field-icon { width: 11pt; height: 11pt; margin-right: 3pt; vertical-align: -.18em; }
        .presence-confirmed { font-weight: bold; }
        .spacious .identity { min-height: 53pt; padding-top: 15pt; padding-bottom: 13pt; }
        .spacious .identity.has-photo { min-height: 47pt; }
        .spacious .identity h1 { font-size: 25pt; }
        .spacious .section-title { margin: 15pt 0 6pt; }
        .spacious .family td { padding: 6pt 9pt; vertical-align: top; font-size: 9pt; line-height: 11pt; }
        .members { border-collapse: separate; border-spacing: 0 4pt; }
        .member { width: 49%; background: #f8f5ec; border: 1pt solid #dbd4c6; padding: 5pt 7pt 5pt; vertical-align: top; }
        .member-gap { width: 2%; }
        .member-empty { width: 49%; }
        .members-dense .member, .members-dense .member-empty { width: 32%; }
        .member-single .member { width: 100%; }
        .member h3 { font-size: 10pt; line-height: 1.15; padding-bottom: 4pt; border-bottom: .5pt solid #d5cdbd; }
        .member-facts td { padding: 4pt 4pt 0 0; vertical-align: top; font-size: 8pt; line-height: 9.5pt; }
        .member-facts .label { font-size: 7pt; }
        .member-facts .member-wide { padding-top: 5pt; }
        .members-dense .member-facts td { padding-top: 2pt; line-height: 9pt; }
        .members-dense .member-facts .label { margin-bottom: 0; }
        .members-dense .member-facts .member-wide { padding-top: 3pt; }
        .spacious .member { padding: 8pt 10pt; }
        .spacious .member h3 { font-size: 12pt; margin-bottom: 5pt; }
        .spacious .member-facts td { font-size: 9pt; line-height: 11pt; }
        .spacious .member-facts .label { font-size: 7.5pt; }
        .supplement p + p { margin-top: 6pt; }
        .supplement-heading { font-family: "Bricolage Grotesque", "DejaVu Sans", sans-serif; font-weight: bold; }
        .footer { position: fixed; bottom: -22pt; width: 100%; padding-top: 5pt; border-top: 1pt solid #dbd4c6; color: #496458; font-size: 7.5pt; }
        .footer-number { text-align: right; }
        .footer-number::after { content: counter(page); }
    </style>
</head>
<body>
    <footer class="footer">
        <table><tr><td>{{ $event }}</td><td class="footer-number">Página </td></tr></table>
    </footer>
    @php($presenceIcon = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><circle cx="8" cy="8" r="8" fill="#27624b"/><path d="m4.5 8 2.25 2.25 4.75-4.75" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>'))
    @foreach ($sheets as $sheet)
        @php($tribeIcon = $sheet['tribe_color'] ? 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path fill="'.$sheet['tribe_color'].'" stroke="#173d32" stroke-width=".45" d="M2 1h1.6v14H2zM4.5 2h9l-2.5 3.2L13.5 8h-9z"/></svg>') : null)
        @foreach ($sheet['pages'] as $members)
            <main @class(['new-page' => ! $loop->parent->first || ! $loop->first, 'spacious' => count($members) <= 3])>
                <header class="brand">
                    <img class="brand-mark" src="{{ $logo }}" alt="">
                    <span class="brand-title">{{ $event }}</span>
                    <span class="brand-date">{{ $dates }}</span>
                    <span class="type">{{ $loop->first ? 'Ficha de inscrição' : 'Ficha de inscrição · Continuação' }}</span>
                </header>
                <div @class(['identity', 'has-photo' => $sheet['photo'], 'has-status' => filled($sheet['status'])])>
                    @if ($sheet['photo'])
                        <img class="portrait" src="{{ $sheet['photo'] }}" alt="Foto da inscrição">
                    @endif
                    <h1>{{ $sheet['title'] }}</h1>
                    @if ($sheet['signature'])
                        <p class="identity-meta">{{ implode(' · ', $sheet['signature']) }}</p>
                    @endif
                    @if (filled($sheet['status']))
                        <div class="status">
                            <span @class([
                                'confirmed' => in_array($sheet['status'], ['Inscrita', 'Pago', 'Aprovado'], true),
                                'waiting' => $sheet['status'] === 'Lista de espera',
                                'cancelled' => $sheet['status'] === 'Cancelado',
                            ])>{{ $sheet['status'] }}</span>
                        </div>
                    @endif
                </div>

                @if ($loop->first && $sheet['family'])
                    <h2 class="section-title">Dados da inscrição</h2>
                    @php($familyColumns = count($members) <= 3 ? 3 : 4)
                    <table class="family">
                        @foreach (array_chunk(array_filter($sheet['family'], fn ($field) => ! $field['wide']), $familyColumns) as $fields)
                            <tr>
                                @foreach ($fields as $field)
                                    <td>
                                        <span class="label">{{ $field['key'] === 'presence' ? 'Presença' : $field['label'] }}</span>
                                        @if ($field['key'] === 'tribe' && $tribeIcon)
                                            <img class="field-icon" src="{{ $tribeIcon }}" alt="">
                                        @endif
                                        @if ($field['key'] === 'presence' && $sheet['presence_confirmed'] !== null)
                                            @if ($sheet['presence_confirmed'])
                                                <img class="field-icon" src="{{ $presenceIcon }}" alt="">
                                                <span class="presence-confirmed">Confirmada</span>
                                            @else
                                                <span>Não confirmada</span>
                                            @endif
                                        @else
                                            <span class="value">{{ $field['value'] }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                @for ($i = count($fields); $i < $familyColumns; $i++)
                                    <td></td>
                                @endfor
                            </tr>
                        @endforeach
                        @foreach (array_filter($sheet['family'], fn ($field) => $field['wide']) as $field)
                            <tr><td colspan="{{ $familyColumns }}"><span class="label">{{ $field['label'] }}</span><span class="value">{{ $field['value'] }}</span></td></tr>
                        @endforeach
                    </table>
                @endif

                @if ($members)
                    <h2 class="section-title">Integrantes</h2>
                    @php($memberColumns = count($members) > 4 ? 3 : (count($members) === 1 ? 1 : 2))
                    <table @class(['members', 'members-dense' => $memberColumns === 3, 'member-single' => $memberColumns === 1])>
                        @foreach (array_chunk($members, $memberColumns) as $row)
                            <tr>
                                @foreach ($row as $member)
                                    @if (! $loop->first)
                                        <td class="member-gap"></td>
                                    @endif
                                    <td class="member">
                                        <h3>{{ $member['name'] }}</h3>
                                        @if ($member['fields'])
                                            @php($factColumns = $memberColumns === 3 ? 2 : 3)
                                            <table class="member-facts">
                                                @foreach (array_chunk(array_filter($member['fields'], fn ($field) => ! $field['wide']), $factColumns) as $fields)
                                                    <tr>
                                                        @foreach ($fields as $field)
                                                            <td><span class="label">{{ $field['label'] }}</span><span class="value">{{ $field['value'] }}</span></td>
                                                        @endforeach
                                                        @for ($i = count($fields); $i < $factColumns; $i++)
                                                            <td></td>
                                                        @endfor
                                                    </tr>
                                                @endforeach
                                                @foreach (array_filter($member['fields'], fn ($field) => $field['wide']) as $field)
                                                    <tr><td class="member-wide" colspan="{{ $factColumns }}"><span class="label">{{ $field['label'] }}</span><span class="value">{{ $field['value'] }}</span></td></tr>
                                                @endforeach
                                            </table>
                                        @endif
                                    </td>
                                @endforeach
                                @for ($i = count($row); $i < $memberColumns; $i++)
                                    <td class="member-gap"></td><td class="member-empty"></td>
                                @endfor
                            </tr>
                        @endforeach
                    </table>
                @endif

                @if ($loop->last && $sheet['details'])
                    <section class="supplement">
                        <h2 class="section-title">Detalhes complementares · {{ $sheet['title'] }}</h2>
                        @foreach ($sheet['details'] as $field)
                            <p>
                                <span class="supplement-heading">{{ $field['name'] }} · {{ $field['label'] }}</span><br>
                                <span class="value">{{ $field['value'] }}</span>
                            </p>
                        @endforeach
                    </section>
                @endif
            </main>
        @endforeach
    @endforeach
</body>
</html>
