<?php

namespace Database\Factories;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Models\Lancamento;
use App\Models\RecebimentoCartao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecebimentoCartao>
 */
class RecebimentoCartaoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lancamento_id' => Lancamento::factory(),
            'numero_repasse' => 1,
            'total_repasses' => 1,
            'valor' => fake()->numberBetween(100, 100000),
            'previsto_em' => fake()->dateTimeBetween('-1 month', '+3 months'),
            'recebido_em' => null,
            'status' => CardReceiptStatus::Expected,
            'modo_conciliacao' => CardReconciliationMode::Manual,
            'conciliado_por' => null,
            'observacao' => null,
        ];
    }
}
