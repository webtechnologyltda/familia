@php
    use App\Enums\PresencaInscricao;
    use App\Support\Campistas\ParishCommunityLabels;
    use App\Support\Contact\WhatsApp;
    use App\Support\Financeiro\BRL;
    use App\Support\Tribes\TribeColor;
    $data = ParishCommunityLabels::familyParticipation($family->form_data ?? []);
    $members = collect($data['familiares'] ?? [])->filter(fn ($member) => is_array($member));
    $phones = WhatsApp::registrationPhones($data);
    $address = collect(['rua', 'numero', 'bairro', 'cidade', 'estado', 'cep'])->map(fn ($key) => $data[$key] ?? null)->filter(fn ($value) => filled($value))->implode(', ');
    $attendance = PresencaInscricao::from((int) (bool) $family->presenca);
    $answer = fn ($value) => match ($value) {
        true, 1, '1' => 'Sim',
        false, 0, '0' => 'Não',
        default => 'Não informado',
    };
@endphp
<article class="family-sheet">
    @include('filament.campistas.partials.family-sheet-header')

    <div class="family-sheet-layout">
        <section class="family-sheet-members">
            <h3>Integrantes da família</h3>
            @forelse ($members as $memberKey => $member)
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
                        @isset($memberRates[$memberKey])
                            <div>
                                <dt>Valor do integrante</dt>
                                <dd><strong>R$ {{ BRL::format($memberRates[$memberKey]['amount']) }}</strong> · {{ $memberRates[$memberKey]['child'] ? 'Tarifa infantil' : 'Tarifa geral' }}</dd>
                            </div>
                        @endisset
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
            <section>
                <h3>Contato e endereço</h3>
                <dl>
                    <dt>Telefones</dt><dd><x-whatsapp-phones :phones="$phones" /></dd>
                    <dt>Endereço</dt><dd>{{ $address ?: 'Endereço não informado' }}</dd>
                    @if (filled($data['ponto_referencia'] ?? null))<dt>Ponto de referência</dt><dd>{{ $data['ponto_referencia'] }}</dd>@endif
                </dl>
                @if ($addressMapUrl)
                    <figure class="family-address-map">
                        <iframe src="{{ $addressMapUrl }}" title="Mapa da região do endereço da família" loading="lazy" referrerpolicy="no-referrer"></iframe>
                        <figcaption>Localização aproximada pelo CEP</figcaption>
                    </figure>
                @elseif ($address)
                    <p class="family-address-note">Endereço não encontrado no mapa.</p>
                @endif
            </section>
            <section>
                <h3>Inscrição</h3>
                <dl class="family-registration-details">
                    <div>
                        <dt>Tribo</dt><dd>{{ $family->tribo ? TribeColor::badge($family->tribo) : 'Sem tribo definida' }}</dd>
                    </div>
                    <div>
                        <dt>Presença</dt>
                        <dd><x-filament::badge :color="$attendance->getColor()" :icon="$attendance->getIcon()">{{ $attendance->getLabel() }}</x-filament::badge></dd>
                    </div>
                    @if (! empty($memberRates))
                        <div class="family-registration-details-wide">
                            <dt>Total calculado da inscrição</dt>
                            <dd><strong>R$ {{ BRL::format(array_sum(array_column($memberRates, 'amount'))) }}</strong> <small>pelas tarifas atuais</small></dd>
                        </div>
                    @endif
                    @if (filled($family->observacoes))
                        <div class="family-registration-details-wide"><dt>Observações</dt><dd>{{ $family->observacoes }}</dd></div>
                    @endif
                </dl>
            </section>
            @include('filament.campistas.partials.family-ledger')
        </aside>
    </div>
</article>
