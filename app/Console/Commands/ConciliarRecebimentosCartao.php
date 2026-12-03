<?php

namespace App\Console\Commands;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\StatusLacamento;
use App\Models\RecebimentoCartao;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('financeiro:conciliar-recebimentos-cartao')]
#[Description('Concilia automaticamente os repasses de cartão que chegaram à data prevista')]
class ConciliarRecebimentosCartao extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $processed = 0;

        RecebimentoCartao::query()
            ->where('status', CardReceiptStatus::Expected->value)
            ->where('modo_conciliacao', CardReconciliationMode::Automatic->value)
            ->whereDate('previsto_em', '<=', today())
            ->whereHas('lancamento', fn ($query) => $query->where('status', StatusLacamento::Pago->value))
            ->orderBy('id')
            ->chunkById(200, function ($receipts) use (&$processed): void {
                foreach ($receipts as $receipt) {
                    $updated = RecebimentoCartao::query()
                        ->whereKey($receipt->getKey())
                        ->where('status', CardReceiptStatus::Expected->value)
                        ->update([
                            'status' => CardReceiptStatus::Received->value,
                            'recebido_em' => now(),
                            'updated_at' => now(),
                        ]);

                    $processed += $updated;
                }
            });

        $this->info("{$processed} recebimento(s) conciliado(s).");

        return self::SUCCESS;
    }
}
