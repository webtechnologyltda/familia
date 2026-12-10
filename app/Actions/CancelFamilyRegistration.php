<?php

namespace App\Actions;

use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Support\FamilyRegistration;
use Illuminate\Support\Facades\DB;

class CancelFamilyRegistration
{
    public static function execute(Campista $family, ?string $reason, bool $refund): void
    {
        $user = auth()->user();
        abort_if($refund && (! $user?->canManagePayments() || ! $user->can('refund_family_registration')), 403);

        DB::transaction(function () use ($family, $reason, $refund) {
            $family = FamilyRegistration::save($family, ['status' => StatusInscricao::Cancelado, 'observacoes' => $reason, 'presenca' => false]);
            if (! $refund) {
                return;
            }
            $charge = Lancamento::where('registration_type', Campista::class)->where('registration_id', $family->id)
                ->lockForUpdate()->first();
            if (! $charge) {
                return;
            }
            $payments = Lancamento::where(fn ($query) => $query->whereKey($charge->id)->orWhere('cobranca_de', $charge->id))
                ->where('status', StatusLacamento::Pago)->lockForUpdate()->get();
            foreach ($payments as $charge) {
                // The original receipt remains in the ledger. Its reversal is linked by ID.
                Lancamento::firstOrCreate(['estorno_de' => $charge->id], [
                    'nome' => 'Estorno - '.$family->nome, 'descricao' => $reason, 'data' => now(),
                    'tipo' => TipoLacamento::Despesa, 'status' => StatusLacamento::Pago,
                    'valor' => -abs($charge->valor), 'forma_pagamento' => $charge->forma_pagamento, 'user_id' => auth()->id(),
                ]);
            }
        });
    }
}
