    @php
        $active = $families->reject(fn ($family) => in_array($family->status, [\App\Enums\StatusInscricao::Espera, \App\Enums\StatusInscricao::Cancelado], true));
    @endphp
    @if ($report === 'ocupacao')
        <p>{{ $active->sum(fn ($family) => count($family->form_data['familiares'] ?? [])) }} participantes em {{ $active->count() }} famílias. Limite: {{ $capacity ?? 'sem limite' }}.</p>
        <p>{{ $families->where('status', \App\Enums\StatusInscricao::Espera)->count() }} famílias na lista de espera.</p>
    @elseif ($report === 'fechamento')
        <p>Saldo de caixa conciliado: R$ {{ number_format($totals['balance'] / 100, 2, ',', '.') }}</p>
    @elseif ($report === 'prestacao-contas')
        <table><thead><tr><th>Categoria</th><th>Valor</th></tr></thead><tbody>
        @foreach (['revenue' => 'Receitas', 'donations' => 'Doações', 'expenses' => 'Despesas', 'balance' => 'Saldo', 'expected_receivable' => 'A receber', 'expected_payable' => 'A pagar'] as $key => $label)
            <tr><td>{{ $label }}</td><td>R$ {{ number_format($totals[$key] / 100, 2, ',', '.') }}</td></tr>
        @endforeach</tbody></table>
    @elseif ($report === 'composicao')
        <table><thead><tr><th>Tribo</th><th>Famílias</th><th>Integrantes</th></tr></thead><tbody>
        @foreach ($active->groupBy(fn ($family) => $family->tribo?->cor ?? 'Sem tribo') as $tribe => $group)
            <tr><td>{{ $tribe }}</td><td>{{ $group->count() }}</td><td>{{ $group->sum(fn ($family) => count($family->form_data['familiares'] ?? [])) }}</td></tr>
        @endforeach</tbody></table>
    @elseif ($report === 'qualidade' || $report === 'pendencias')
        <ul>@foreach ($active as $family)
            @php
                $issues = $report === 'qualidade'
                    ? ['Telefone ausente' => blank($family->form_data['telefone_contato'] ?? null), 'Endereço incompleto' => blank($family->form_data['rua'] ?? null) || blank($family->form_data['cidade'] ?? null), 'Dados de integrante incompletos' => empty($family->form_data['familiares']) || collect($family->form_data['familiares'])->contains(fn ($member) => blank($member['nome'] ?? null) || blank($member['Idade'] ?? null))]
                    : ['Tribo pendente' => ! $family->tribo, 'Presença pendente' => ! $family->presenca];
            @endphp
            @if (array_filter($issues))<li>{{ $family->nome }} · {{ implode(', ', array_keys(array_filter($issues))) }}</li>@endif
        @endforeach</ul>
    @elseif ($report === 'inadimplencia')
        <ul>@foreach ($active->where('status', \App\Enums\StatusInscricao::Pendente) as $family)
            <li>{{ $family->nome }} · {{ count($family->form_data['familiares'] ?? []) }} integrantes · {{ $family->form_data['telefone_contato'] ?? '' }}</li>
        @endforeach</ul>
    @elseif ($report === 'camisetas')
        <table><thead><tr><th>Tamanho</th><th>Quantidade</th></tr></thead><tbody>
            @foreach ($active->flatMap(fn ($family) => array_values($family->form_data['familiares'] ?? []))->countBy(fn ($member) => ($member['tamanho_camiseta'] ?? '') === 'O' ? ($member['tamanho_camiseta_outro'] ?? 'Outro') : ($member['tamanho_camiseta'] ?? 'Sem informação')) as $size => $count)
                <tr><td>{{ $size }}</td><td>{{ $count }}</td></tr>
            @endforeach
        </tbody></table>
    @elseif ($report === 'tribos')
        @foreach ($active->groupBy(fn ($family) => $family->tribo?->cor ?? 'Sem tribo') as $tribe => $group)
            <section><h3>{{ $tribe }}</h3><ul>@foreach ($group as $family)<li>{{ $family->nome }} · {{ count($family->form_data['familiares'] ?? []) }} integrantes</li>@endforeach</ul></section>
        @endforeach
    @else
        @foreach ($report === 'enfermagem' ? $active : $families as $family)
            <section><h3>{{ $family->nome }}</h3>
                @switch($report)
                    @case('contatos')
                        <p>{{ $family->form_data['telefone_contato'] ?? '' }} · {{ $family->form_data['telefone_contato1'] ?? '' }}</p>
                        <p>{{ collect($family->form_data)->only(['rua','numero','bairro','cidade','estado'])->implode(', ') }}</p>
                        @break
                    @case('pagamentos')
                        <p>{{ $family->status->getLabel() }} · {{ $family->forma_pagamento?->getLabel() }} · {{ $family->presenca ? 'Presente' : 'Presença pendente' }}</p>
                        @break
                    @default
                        <ul>@foreach ($family->form_data['familiares'] ?? [] as $member)
                            @if ($report === 'fichas' || !empty($member['toma_remedio']) || !empty($member['tem_recomendacao']))
                                <li>{{ $member['nome'] ?? '' }} · {{ $member['Idade'] ?? '—' }} anos · {{ $member['parentesco'] ?? '' }}
                                @if ($report === 'enfermagem') · {{ $member['remedio'] ?? '' }} {{ $member['recomendacao'] ?? '' }} @endif</li>
                            @endif
                        @endforeach</ul>
                @endswitch
            </section>
        @endforeach
    @endif
