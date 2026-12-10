<?php

namespace App\Settings;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use App\Enums\CardReconciliationMode;
use App\Enums\LiberacaoInscricoesStatusEnum;
use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public int $cartao_maximo_parcelas = 12;

    public CardReceiptRule $cartao_regra_recebimento = CardReceiptRule::InstallmentSchedule;

    public int $cartao_primeiro_repasse_dias = 30;

    public int $cartao_intervalo_repasses_dias = 30;

    public CardDayCountingMode $cartao_contagem_dias = CardDayCountingMode::CalendarDays;

    public CardReconciliationMode $cartao_modo_conciliacao = CardReconciliationMode::Manual;

    public int $valor_acampamento = 20000;

    public int $valor_acampamento_infantil = 10000;

    public int $idade_maxima_valor_infantil = 10;

    public int $valor_equipe_interna = 8000;

    public int $valor_equipe_externa = 8000;

    public ?string $pix_copia_cola = null;

    public ?string $dados_bancarios = null;

    public ?string $telefone_atendente;

    public ?int $qtd_max_vagas;

    public ?int $qtd_max_vagas_feminino;

    public ?int $qtd_max_vagas_masculino;

    public ?\DateTime $data_inicio_inscricoes;

    public ?\DateTime $data_final_inscricoes;

    public int $liberacao_inscricoes_status;

    public bool $equipe_trabalho_habilitada = true;

    public int $liberacao_inscricoes_equipe_trabalho_status;

    public ?string $liberacao_inscricoes_bloco;

    public bool $exigir_link_acesso_inscricoes_campistas = false;

    public string $codigo_acesso_inscricoes_campistas = '';

    public bool $exigir_link_acesso_inscricoes_equipe_trabalho = false;

    public string $codigo_acesso_inscricoes_equipe_trabalho = '';

    public string $redirecionamento_pagina_inicial_inscricoes = 'campistas';

    public function campistaRegistrationStatus(): LiberacaoInscricoesStatusEnum
    {
        return LiberacaoInscricoesStatusEnum::tryFrom($this->liberacao_inscricoes_status)
            ?? LiberacaoInscricoesStatusEnum::ENCERRADO;
    }

    public static function group(): string
    {
        return 'general';
    }
}
