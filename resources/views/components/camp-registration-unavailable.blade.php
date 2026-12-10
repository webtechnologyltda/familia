@php($isPaused = $registrationStatus === \App\Enums\LiberacaoInscricoesStatusEnum::TRANCADO)

<section @class(['camp-registration-state', 'camp-registration-state-paused' => $isPaused]) aria-labelledby="camp-registration-state-title">
    <div class="camp-registration-state-copy">
        @if ($isPaused)
            <h3 id="camp-registration-state-title">Inscrições temporariamente trancadas</h3>
            <p>O formulário está pausado no momento. Volte mais tarde para conferir se as inscrições foram liberadas.</p>
        @else
            <h3 id="camp-registration-state-title">Inscrições encerradas</h3>
            <p>O período de inscrição para esta edição do Acampamento de Família terminou.</p>
        @endif
    </div>

    @if ($isPaused)
        <svg class="camp-registration-state-art" viewBox="0 0 360 220" aria-hidden="true" focusable="false" fill="none">
            <path d="M74 175V102a106 106 0 0 1 212 0v73Z" fill="var(--state-wash)" />
            <path d="M44 176h272M77 190h206" stroke="var(--state-detail)" stroke-width="2" stroke-linecap="round" />
            <path d="M180 18a84 84 0 0 1 84 84" stroke="var(--state-detail)" stroke-width="1.5" stroke-dasharray="3 6" />
            <use href="#camp-pine" x="101" y="102" style="color:var(--state-detail)" />
            <use href="#camp-pine" x="235" y="84" style="color:var(--state-detail)" />
            <g stroke="var(--pine)" stroke-width="3.5" stroke-linejoin="round">
                <path d="M120 176v-65l9-8 9 8v65m84 0v-65l9-8 9 8v65" fill="var(--paper)" />
                <path d="M110 126h140v19H110z" fill="var(--state-accent)" />
            </g>
            <g stroke="var(--pine)" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M172 124v-7a8 8 0 0 1 16 0v7" />
                <rect x="165" y="124" width="30" height="27" rx="5" fill="var(--paper)" />
                <path d="M180 135v5" />
            </g>
            <path d="M163 81v17m17-24v24m17-17v17" stroke="var(--state-detail)" stroke-width="2" stroke-linecap="round" />
        </svg>
    @else
        <svg class="camp-registration-state-art" viewBox="0 0 360 220" aria-hidden="true" focusable="false" fill="none">
            <path d="M74 175V102a106 106 0 0 1 212 0v73Z" fill="var(--state-wash)" />
            <path d="M44 176h272M77 190h206" stroke="var(--state-detail)" stroke-width="2" stroke-linecap="round" />
            <path d="M180 18a84 84 0 0 1 84 84" stroke="var(--state-detail)" stroke-width="1.5" stroke-dasharray="3 6" />
            <use href="#camp-pine" x="91" y="113" style="color:var(--state-detail)" />
            <use href="#camp-pine" x="245" y="100" style="color:var(--state-detail)" />
            <g stroke="var(--pine)" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M143 155V74a5 5 0 0 1 5-5h48l19 19v67a5 5 0 0 1-5 5h-62a5 5 0 0 1-5-5Z" fill="var(--paper)" />
                <path d="M196 69v19h19M155 103h26m-26 11h19m-19 11h13" />
                <path d="M128 137h103l-10 39h-83z" fill="var(--state-accent)" />
                <path d="M173 151h13" />
                <circle cx="215" cy="108" r="18" fill="var(--paper)" />
                <path d="m208 108 5 5 9-10" />
            </g>
        </svg>
    @endif
</section>
