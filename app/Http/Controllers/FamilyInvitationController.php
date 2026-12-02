<?php

namespace App\Http\Controllers;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use App\Support\FamilyRegistration;
use Illuminate\Support\Facades\DB;

class FamilyInvitationController extends Controller
{
    public function show(Campista $family, string $key)
    {
        $this->ensureActive($family, $key);

        return view('family-invitation', compact('family'));
    }

    public function confirm(Campista $family, string $key)
    {
        DB::transaction(function () use ($family, $key) {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $family = Campista::lockForUpdate()->findOrFail($family->id);
            $this->ensureActive($family, $key);
            FamilyRegistration::save($family, ['status' => StatusInscricao::Pendente]);
            $family->forceFill(['invitation_key' => null])->save();
        });

        return view('family-invitation', ['family' => $family, 'confirmed' => true]);
    }

    private function ensureActive(Campista $family, string $key): void
    {
        abort_unless($family->status === StatusInscricao::Espera && hash_equals((string) $family->invitation_key, $key), 410);
    }
}
