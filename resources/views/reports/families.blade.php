@php
    $active = $families->reject(fn ($family) => in_array($family->status, [\App\Enums\StatusInscricao::Espera, \App\Enums\StatusInscricao::Cancelado], true));
@endphp
@if ($report === 'ocupacao')
    <dl class="metrics">
        <div><dt>Participantes inscritos</dt><dd>{{ $active->sum(fn ($family) => count($family->form_data['familiares'] ?? [])) }}</dd></div>
        <div><dt>Famílias inscritas</dt><dd>{{ $active->count() }}</dd></div>
        <div><dt>Limite de participantes</dt><dd>{{ $capacity ?? 'Sem limite' }}</dd></div>
        <div><dt>Famílias em espera</dt><dd>{{ $families->where('status', \App\Enums\StatusInscricao::Espera)->count() }}</dd></div>
    </dl>
@elseif ($report === 'fechamento')
    <p class="balance">Saldo de caixa conciliado <strong>R$ {{ number_format($totals['balance'] / 100, 2, ',', '.') }}</strong></p>
    <table class="numeric">
        <thead><tr><th>Forma de pagamento</th><th>Entradas</th><th>Despesas</th><th>Saldo</th></tr></thead>
        <tbody>
            @foreach ($totals['payment_methods'] as $method => $amounts)
                <tr>
                    <td>{{ \App\Enums\FormaPagamento::from($method)->getLabel() }}</td>
                    @foreach ([$amounts['revenue'] + $amounts['donations'], $amounts['expenses'], $amounts['balance']] as $value)
                        <td>R$ {{ number_format($value / 100, 2, ',', '.') }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif ($report === 'prestacao-contas')
    <table class="numeric"><thead><tr><th>Categoria</th><th>Valor</th></tr></thead><tbody>
    @foreach (['revenue' => 'Receitas', 'donations' => 'Doações', 'expenses' => 'Despesas', 'balance' => 'Saldo', 'expected_receivable' => 'A receber', 'expected_payable' => 'A pagar'] as $key => $label)
        <tr><td>{{ $label }}</td><td>R$ {{ number_format($totals[$key] / 100, 2, ',', '.') }}</td></tr>
    @endforeach</tbody></table>
@elseif (($report === 'contatos' || $report === 'pagamentos' || $report === 'fichas') ? $families->isEmpty() : $active->isEmpty())
    <p>Nenhuma família para este relatório.</p>
@elseif ($report === 'composicao')
    <table class="numeric"><thead><tr><th>Tribo</th><th>Famílias</th><th>Integrantes</th></tr></thead><tbody>
    @foreach ($active->groupBy(fn ($family) => $family->tribo?->cor ?? 'Sem tribo') as $tribe => $group)
        <tr><td>{{ $tribe }}</td><td>{{ $group->count() }}</td><td>{{ $group->sum(fn ($family) => count($family->form_data['familiares'] ?? [])) }}</td></tr>
    @endforeach</tbody></table>
@elseif ($report === 'qualidade' || $report === 'pendencias')
    @php
        $hasIssues = false;
    @endphp
    <table><thead><tr><th>Família</th><th>Pendências identificadas</th></tr></thead><tbody>@foreach ($active as $family)
        @php
            $issues = $report === 'qualidade'
                ? ['Telefone ausente' => blank($family->form_data['telefone_contato'] ?? null), 'Endereço incompleto' => blank($family->form_data['rua'] ?? null) || blank($family->form_data['cidade'] ?? null), 'Dados de integrante incompletos' => empty($family->form_data['familiares']) || collect($family->form_data['familiares'])->contains(fn ($member) => blank($member['nome'] ?? null) || blank($member['data_nascimento'] ?? null))]
                : ['Tribo pendente' => ! $family->tribo, 'Presença pendente' => ! $family->presenca];
        @endphp
        @if (array_filter($issues))
            @php
                $hasIssues = true;
            @endphp
            <tr><td>{{ $family->nome }}</td><td>{{ implode(' · ', array_keys(array_filter($issues))) }}</td></tr>
        @endif
    @endforeach
    @unless ($hasIssues)<tr><td colspan="2">Nenhuma pendência identificada.</td></tr>@endunless
    </tbody></table>
@elseif ($report === 'inadimplencia')
    <table><thead><tr><th>Família</th><th>Integrantes</th><th>Telefone de contato</th></tr></thead><tbody>
    @forelse ($active->where('status', \App\Enums\StatusInscricao::Pendente) as $family)
        <tr><td>{{ $family->nome }}</td><td>{{ count($family->form_data['familiares'] ?? []) }}</td><td>{{ $family->form_data['telefone_contato'] ?? 'Não informado' }}</td></tr>
    @empty<tr><td colspan="3">Nenhuma inscrição pendente de pagamento.</td></tr>@endforelse
    </tbody></table>
@elseif ($report === 'camisetas')
    <table class="numeric"><thead><tr><th>Tamanho</th><th>Quantidade</th></tr></thead><tbody>
        @foreach ($active->flatMap(fn ($family) => array_values($family->form_data['familiares'] ?? []))->countBy(fn ($member) => ($member['tamanho_camiseta'] ?? '') === 'O' ? ($member['tamanho_camiseta_outro'] ?? 'Outro') : ($member['tamanho_camiseta'] ?? 'Sem informação')) as $size => $count)
            <tr><td>{{ $size }}</td><td>{{ $count }}</td></tr>
        @endforeach
    </tbody></table>
@elseif ($report === 'tribos')
    @foreach ($active->groupBy(fn ($family) => $family->tribo?->cor ?? 'Sem tribo') as $tribe => $group)
        <section class="tribe"><h3 class="family-heading">{{ $tribe }}</h3>
            <table class="numeric"><thead><tr><th>Família</th><th>Integrantes</th></tr></thead><tbody>
                @foreach ($group as $family)<tr><td>{{ $family->nome }}</td><td>{{ count($family->form_data['familiares'] ?? []) }}</td></tr>@endforeach
            </tbody></table>
        </section>
    @endforeach
@elseif (in_array($report, ['contatos', 'pagamentos'], true))
    <table>
        <thead><tr><th>Família</th>
            @if ($report === 'contatos')<th>Telefones</th><th>Endereço</th>
            @else<th>Inscrição</th><th>Forma de pagamento</th><th>Presença</th>@endif
        </tr></thead>
        <tbody>@foreach ($families as $family)
            <tr><td><strong>{{ $family->nome }}</strong></td>
                @if ($report === 'contatos')
                    <td>{{ collect($family->form_data)->only(['telefone_contato', 'telefone_contato1'])->filter()->implode(' · ') ?: 'Telefone não informado' }}</td>
                    <td>{{ collect($family->form_data)->only(['rua', 'numero', 'bairro', 'cidade', 'estado'])->filter()->implode(', ') ?: 'Não informado' }}</td>
                @else
                    <td>{{ $family->status->getLabel() }}</td><td>{{ $family->forma_pagamento?->getLabel() ?? 'Forma não informada' }}</td><td>{{ $family->presenca ? 'Presente' : 'Presença pendente' }}</td>
                @endif
            </tr>
        @endforeach</tbody>
    </table>
@else
    @php
        $rows = $report === 'enfermagem' ? $active : $families;
        $hasRows = false;
    @endphp
    @foreach ($rows as $family)
        @php
            $members = collect($family->form_data['familiares'] ?? []);
            if ($report === 'enfermagem') {
                $members = $members->filter(fn ($member) => is_array($member) && \App\Support\Campistas\MemberHealth::details($member) !== null);
            }
        @endphp
        @continue($report === 'enfermagem' && $members->isEmpty())
        @php
            $hasRows = true;
        @endphp
        <section class="family">
            <div class="family-heading">
                <h3>{{ $family->nome }}</h3>
                <p class="sub">Inscrição #{{ $family->getKey() }} · {{ $family->tribo?->cor ?? 'Sem tribo' }} · {{ $family->status->getLabel() }}</p>
            </div>
            <table>
                <thead><tr><th>Integrante</th><th>Idade</th><th>{{ $report === 'enfermagem' ? 'Cuidados informados' : 'Vínculo familiar' }}</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>{{ $member['nome'] ?? '—' }}</td>
                            <td>{{ \App\Support\Campistas\MemberAge::years($member) ?? '—' }}@if (blank($member['data_nascimento'] ?? null) && filled($member['Idade'] ?? $member['idade'] ?? null)) <small>(na inscrição)</small>@endif</td>
                            <td>
                                @if ($report === 'enfermagem')
                                    @php($health = \App\Support\Campistas\MemberHealth::details($member))
                                    @if ($health['medication'] !== null)
                                        <p>Medicamento: {{ $health['medication'] }}</p>
                                        <p>Uso controlado: {{ $health['controlled'] }}</p>
                                    @endif
                                    @if ($health['recommendation'] !== null)<p>Recomendação: {{ $health['recommendation'] }}</p>@endif
                                @else
                                    {{ \App\Support\Campistas\FamilyMemberRole::label($member['parentesco'] ?? null) ?? '—' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Integrantes não informados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endforeach
    @unless ($hasRows)<p>Nenhum cuidado de enfermagem informado.</p>@endunless
@endif
