<?php

namespace App\Actions;

use App\Jobs\SendNewRegistrationNotification;
use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use Illuminate\Support\Facades\DB;

final class DeleteFamilyRegistration
{
    public static function execute(Campista|EquipeTrabalho $registration): void
    {
        DB::transaction(function () use ($registration): void {
            // Match the lock order used when saving a registration or allocating its payment.
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $registration = $registration->newQuery()->lockForUpdate()->findOrFail($registration->getKey());

            $charge = Lancamento::query()
                ->where('registration_type', $registration->getMorphClass())
                ->where('registration_id', $registration->getKey())
                ->lockForUpdate()
                ->first();

            if ($charge) {
                DeleteLancamento::deleteWithDependents($charge);
            }

            SendNewRegistrationNotification::deleteFor($registration);
            $registration->delete();
        }, attempts: 3);
    }
}
