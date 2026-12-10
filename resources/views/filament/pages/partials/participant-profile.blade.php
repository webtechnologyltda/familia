@php
    $participants = $population['participants'];
    $familySizes = $population['family_sizes'];
    $largestGroup = $familySizes ? max($familySizes) : 1;
    $breakdowns = [
        ['Por idade', 'heroicon-o-calendar-days', [
            ['Crianças (até '.$population['age_limit'].' anos)', $population['children'], 'warm'],
            ['Adolescentes ('.($population['age_limit'] + 1).' a 17 anos)', $population['adolescents'], 'blue'],
            ['Adultos (18 anos ou mais)', $population['adults'], 'green'],
            ['Idade não informada', $population['unknown_age'], 'muted'],
        ]],
        ['Por sexo', 'fas-venus-mars', [
            ['Masculino', $population['men'], 'gender-blue'],
            ['Feminino', $population['women'], 'gender-pink'],
            ['Sexo não informado', $population['unknown_gender'], 'muted'],
        ]],
    ];
@endphp

<section class="dashboard-population" aria-labelledby="dashboard-population-title">
    <header class="dashboard-summary-header">
        <div>
            <h2 id="dashboard-population-title">Perfil dos participantes</h2>
            <p>Integrantes de famílias com inscrição paga ou pendente.</p>
        </div>
    </header>

    <div class="dashboard-population-panel">
        <dl class="dashboard-population-totals">
            <div>
                <dt>Total de participantes</dt>
                <dd>
                    {{ number_format($participants, 0, ',', '.') }}
                    <svg class="dashboard-population-art" viewBox="0 0 190 106" aria-hidden="true" focusable="false" fill="none">
                        <path d="M37 85V62a57 57 0 0 1 114 0v23Z" fill="#dce9da" />
                        <path d="M28 89h134" stroke="#8db09b" stroke-width="2" stroke-linecap="round" />
                        <path d="M120 14h10m-5-5v10M48 28h8m-4-4v8m108 23h6m-3-3v6" stroke="#39816a" stroke-width="2" stroke-linecap="round" />
                        <g stroke="#265c4b" stroke-width="2.5" stroke-linejoin="round">
                            <circle cx="61" cy="52" r="8" fill="#fbfaf3" />
                            <path d="M43 85v-4a18 18 0 0 1 36 0v4Z" fill="#a9cbb7" />
                            <circle cx="129" cy="52" r="8" fill="#fbfaf3" />
                            <path d="M111 85v-4a18 18 0 0 1 36 0v4Z" fill="#a9cbb7" />
                            <circle cx="95" cy="42" r="10" fill="#fbfaf3" />
                            <path d="M72 85v-7a23 23 0 0 1 46 0v7Z" fill="#79ab92" />
                        </g>
                    </svg>
                </dd>
            </div>
            <div>
                <dt>Média de integrantes por família</dt>
                <dd>
                    {{ $population['families'] > 0 ? number_format($population['average'], 1, ',', '.') : '—' }}
                    <svg class="dashboard-population-art" viewBox="0 0 190 106" aria-hidden="true" focusable="false" fill="none">
                        <path d="M36 85V66a59 59 0 1 1 118 0v19Z" fill="#dce9da" />
                        <path d="M28 89h134" stroke="#8db09b" stroke-width="2" stroke-linecap="round" />
                        <path d="M35 39h8m-4-4v8m114-16h10m-5-5v10" stroke="#39816a" stroke-width="2" stroke-linecap="round" />
                        <g stroke="#265c4b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M119 35V25h10v17" fill="#a9cbb7" />
                            <path d="M59 46 95 21l36 25v39H59Z" fill="#fbfaf3" />
                            <circle cx="83" cy="58" r="6" fill="#dce9da" />
                            <circle cx="107" cy="58" r="6" fill="#dce9da" />
                            <path d="M70 85v-4a13 13 0 0 1 26 0v4m-2 0v-4a13 13 0 0 1 26 0v4" fill="#a9cbb7" />
                        </g>
                    </svg>
                </dd>
            </div>
        </dl>
        @if ($participants > 0)
            <div class="dashboard-population-charts">
                <section class="dashboard-population-sizes" aria-label="Tamanho das famílias">
                    <h3>
                        <x-heroicon-o-home aria-hidden="true" />
                        Famílias por número de integrantes
                    </h3>
                    <dl class="dashboard-population-bars">
                        @foreach ($familySizes as $size => $families)
                            <div>
                                <dt>{{ $size }} {{ $size === 1 ? 'integrante' : 'integrantes' }}</dt>
                                <dd>
                                    <span class="dashboard-population-track" aria-hidden="true">
                                        <span style="width: {{ 100 * $families / $largestGroup }}%"></span>
                                    </span>
                                    <span>{{ number_format($families, 0, ',', '.') }}<span class="fi-sr-only"> {{ $families === 1 ? 'família' : 'famílias' }}</span></span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @foreach ($breakdowns as [$heading, $icon, $groups])
                    <section>
                        <h3><x-filament::icon :icon="$icon" :style="$icon === 'fas-venus-mars' ? 'overflow: visible' : ''" aria-hidden="true" />{{ $heading }}</h3>
                        <div class="dashboard-population-stack" aria-hidden="true">
                            @foreach ($groups as [$label, $count, $tone])
                                <span class="dashboard-population-{{ $tone }}" style="flex-grow: {{ $count }}"></span>
                            @endforeach
                        </div>
                        <dl class="dashboard-population-legend">
                            @foreach ($groups as [$label, $count, $tone])
                                <div>
                                    <dt><span class="dashboard-population-{{ $tone }}" aria-hidden="true"></span>{{ $label }}</dt>
                                    <dd>{{ number_format($count, 0, ',', '.') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($heading === 'Por idade')
                            <p class="dashboard-population-note">A tarifa infantil vale até {{ $childPricingAgeLimit }} anos.</p>
                        @endif
                    </section>
                @endforeach
            </div>
        @else
            <p class="dashboard-population-empty">Ainda não há integrantes cadastrados nas inscrições pagas ou pendentes.</p>
        @endif
        @if ($participants > 0 && $population['without_roster'] > 0)
            <p class="dashboard-population-note dashboard-population-caveat">
                {{ number_format($population['without_roster'], 0, ',', '.') }}
                {{ $population['without_roster'] === 1
                    ? 'inscrição sem integrantes cadastrados ficou fora da média e do gráfico de tamanho.'
                    : 'inscrições sem integrantes cadastrados ficaram fora da média e do gráfico de tamanho.' }}
            </p>
        @endif
    </div>
</section>
