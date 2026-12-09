@php
    use App\Support\Campistas\ParishCommunityLabels;
    $data = ParishCommunityLabels::familyParticipation($family->form_data ?? []);
    $members = collect($data['familiares'] ?? [])->filter(fn ($member) => is_array($member));
    $phones = array_unique(array_filter([
        $data['telefone_contato'] ?? $data['telefone_campista'] ?? null,
        $data['telefone_contato1'] ?? $data['telefone_reponsavel'] ?? null,
    ]));
    $address = collect(['rua', 'numero', 'bairro', 'cidade', 'estado', 'cep'])->map(fn ($key) => $data[$key] ?? null)->filter(fn ($value) => filled($value))->implode(', ');
    $answer = fn ($value) => match ($value) {
        true, 1, '1' => 'Sim',
        false, 0, '0' => 'Não',
        default => 'Não informado',
    };
    $photo = $family->avatar_url;
    if ($photo && ! str_starts_with($photo, 'https://') && ! str_starts_with($photo, 'http://')) {
        $photo = Storage::disk('public')->url($photo);
    }
@endphp
<article class="family-sheet">
    <header class="family-sheet-hero">
        <div class="family-sheet-photo" x-data>
            @if ($photo)
                <button type="button" class="family-sheet-photo-trigger" aria-label="Ampliar foto da família" aria-haspopup="dialog" x-on:click="$refs.enlargedPhoto.showModal()">
                    <img src="{{ $photo }}" alt="" x-on:error="$el.parentElement.hidden = true">
                </button>
                <dialog class="family-sheet-photo-dialog" x-ref="enlargedPhoto" aria-label="Foto da família {{ $family->nome }}">
                    <form method="dialog">
                        <button type="submit" class="family-sheet-photo-close" aria-label="Fechar foto" autofocus>
                            <x-heroicon-o-x-mark />
                        </button>
                    </form>
                    <img src="{{ $photo }}" alt="Foto da família {{ $family->nome }}" loading="lazy">
                </dialog>
            @endif
        </div>
        <div>
            <p>Inscrição #{{ $family->getKey() }} @if ($family->created_at) · {{ $family->created_at->format('d/m/Y') }} @endif</p>
            <h2>Família {{ $family->nome }}</h2>
            <span>{{ $members->count() }} {{ $members->count() === 1 ? 'integrante' : 'integrantes' }}</span>
        </div>
        @if ($family->status)
            <x-filament::badge :color="$family->status->getColor()">{{ $family->status->getLabel() }}</x-filament::badge>
        @endif
    </header>

    <div class="family-sheet-layout">
        <section class="family-sheet-members">
            <h3>Integrantes da família</h3>
            @forelse ($members as $member)
                @php
                    $name = $member['nome'] ?? 'Nome não informado';
                    $age = \App\Support\Campistas\MemberAge::years($member);
                    $kin = $member['parentesco'] ?? null;
                    $shirt = $member['tamanho_camiseta'] ?? null;
                    $care = [
                        ['Medicamentos', 'toma_remedio', 'remedio'],
                        ...((bool) ($member['toma_remedio'] ?? false) && auth()->user()->can('report_health')
                            ? [['Uso controlado', 'medicamento_controlado', 'medicamento_controlado_observacao']]
                            : []),
                        ['Recomendações especiais', 'tem_recomendacao', 'recomendacao'],
                    ];
                @endphp
                <section class="family-member">
                    <div class="family-member-identity">
                        <span aria-hidden="true">{{ str($name)->substr(0, 1)->upper() }}</span>
                        <div><h4>{{ $name }}</h4>
                            <p>{{ collect([\App\Support\Campistas\FamilyMemberRole::label($kin), filled($age) ? $age.' '.($age === 1 ? 'ano' : 'anos').(blank($member['data_nascimento'] ?? null) ? ' na inscrição' : '') : null])->filter()->implode(' · ') }}</p>
                        </div>
                    </div>
                    <dl class="family-member-facts">
                        <div><dt>Camiseta</dt><dd>{{ $shirt === 'O' ? ($member['tamanho_camiseta_outro'] ?? 'Outro') : ($shirt ?? 'Não informada') }}</dd></div>
                        <div><dt>Já participou de algum retiro ou acampamento?</dt><dd>{{ $answer($member['ja_participou_retiro'] ?? null) }}</dd></div>
                        @if (($member['ja_participou_retiro'] ?? false) && filled($member['retiros_acampamentos'] ?? null))
                            <div><dt>Retiros e acampamentos anteriores</dt><dd>{{ $member['retiros_acampamentos'] }}</dd></div>
                        @endif
                    </dl>
                    <dl class="family-member-care">
                        @foreach ($care as [$label, $flag, $detail])
                            <div><dt>{{ $label }}</dt><dd>{{ $answer($member[$flag] ?? null) }}@if (filled($member[$detail] ?? null) && !in_array($member[$flag] ?? null, [false, 0, '0'], true)) · {{ $member[$detail] }}@endif</dd></div>
                        @endforeach
                    </dl>
                </section>
            @empty
                <p>Nenhum integrante cadastrado nesta ficha.</p>
            @endforelse
        </section>
        <aside class="family-sheet-aside">
            <section><h3>Participação da família</h3><dl>
                <dt>Paróquia e comunidade</dt><dd>{{ ParishCommunityLabels::familyLabel($data) }}</dd>
                @if (blank($data['paroquia'] ?? null) && ! empty($data['participacoes_anteriores']))
                    <dt>Informações anteriores dos integrantes</dt><dd>{{ implode('; ', $data['participacoes_anteriores']) }}</dd>
                @endif
            </dl></section>
            <section><h3>Contato e endereço</h3><dl>
                <dt>Telefones</dt><dd>{{ implode(' · ', $phones) ?: 'Não informados' }}</dd>
                <dt>Endereço</dt><dd>{{ $address ?: 'Não informado' }}</dd>
                @if (filled($data['ponto_referencia'] ?? null))<dt>Ponto de referência</dt><dd>{{ $data['ponto_referencia'] }}</dd>@endif
            </dl></section>
            <section><h3>Inscrição e pagamento</h3><dl>
                <dt>Tribo</dt><dd>{{ $family->tribo?->cor ?? 'Sem tribo definida' }}</dd>
                <dt>Presença</dt><dd>{{ $family->presenca ? 'Confirmada' : 'Não confirmada' }}</dd>
                <dt>Forma de pagamento</dt><dd>{{ $family->forma_pagamento?->getLabel() ?? 'Não informada' }}</dd>
                @if ($family->dia_pagamento)<dt>Data de pagamento</dt><dd>{{ $family->dia_pagamento->format('d/m/Y') }}</dd>@endif
                @if (filled($data['comprovante_nome'] ?? null))<dt>Nome do comprovante</dt><dd>{{ $data['comprovante_nome'] }}</dd>@endif
                @if (filled($family->observacoes))<dt>Observações</dt><dd>{{ $family->observacoes }}</dd>@endif
            </dl></section>
        </aside>
    </div>
</article>
