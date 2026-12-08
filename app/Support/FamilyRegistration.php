<?php

namespace App\Support;

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use App\Jobs\SendNewRegistrationNotification;
use App\Models\Campista;
use App\Models\CategoriaLancamento;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use App\Settings\GeneralSettings;
use App\Support\Campistas\MemberAge;
use App\Support\Campistas\ParishCommunityLabels;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FamilyRegistration
{
    public static function save(Campista|EquipeTrabalho $family, array $data, bool $public = false, ?string $submissionKey = null): Campista|EquipeTrabalho
    {
        return DB::transaction(function () use ($family, $data, $public, $submissionKey) {

            $camp = $family instanceof Campista;
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $settings = app(GeneralSettings::class);
            abort_unless($camp || $settings->equipe_trabalho_habilitada, 403);

            if ($public && $submissionKey !== null) {
                $existing = $family->newQuery()->where('submission_key', $submissionKey)->first();
                if ($existing) {
                    return $existing;
                }
                $family->submission_key = $submissionKey;
            }
            if ($public) {
                abort_unless(app(RegistrationAccessGuard::class)->canAccess(request(), $camp ? RegistrationAccessGuard::AUDIENCE_CAMPISTAS : RegistrationAccessGuard::AUDIENCE_EQUIPE_TRABALHO, $settings), 403);
            }
            if ($public && ($camp ? $settings->liberacao_inscricoes_status : $settings->liberacao_inscricoes_equipe_trabalho_status) !== 0) {
                throw ValidationException::withMessages(['data.nome' => 'As inscrições estão fechadas.']);
            }
            if ($family->exists) {
                $family = $family->newQuery()->lockForUpdate()->findOrFail($family->getKey());
            }
            $previousStatus = $family->status;
            $previousMembers = $family->form_data['familiares'] ?? [];
            $previousGroup = $family->grupo_equipe_trabalho_id;
            $previousForm = ParishCommunityLabels::familyParticipation($family->form_data ?? []);
            if (array_key_exists('paroquia', $data['form_data'] ?? [])) {
                unset($previousForm['comunidade'], $previousForm['outra_comunidade']);
            }
            $data['form_data'] = array_replace($previousForm, $data['form_data'] ?? []);
            $members = $data['form_data']['familiares'] ?? [];
            if (empty($members) || blank($data['nome'] ?? $family->nome)) {
                throw ValidationException::withMessages(['data.nome' => 'Informe o sobrenome e pelo menos um integrante.']);
            }
            $family->fill($data);
            if ($camp && $family->status !== StatusInscricao::Cancelado && $family->status !== StatusInscricao::Espera && $settings->qtd_max_vagas !== null) {
                $others = Campista::whereNotIn('status', [StatusInscricao::Cancelado, StatusInscricao::Espera])
                    ->when($family->exists, fn ($q) => $q->whereKeyNot($family->id));
                $occupied = $others->pluck('form_data')->sum(fn ($form) => count($form['familiares'] ?? []));
                if ($occupied + count($members) > $settings->qtd_max_vagas) {
                    if ($family->exists) {
                        throw ValidationException::withMessages(['data.form_data.familiares' => 'Não há vagas para todos os integrantes.']);
                    }
                    $family->status = StatusInscricao::Espera;
                }
            }
            $new = ! $family->exists;
            if ($camp && $family->status !== StatusInscricao::Espera) {
                $family->invitation_key = null;
            }
            $family->save();
            if ($new) {
                SendNewRegistrationNotification::dispatch($family::class, $family->id, $family->nome)->afterCommit();
            }
            $charge = Lancamento::where('registration_type', $family->getMorphClass())->where('registration_id', $family->id)->lockForUpdate()->first();
            if ($camp && $family->status === StatusInscricao::Espera) {
                if ($charge) {
                    throw ValidationException::withMessages(['data.status' => 'Somente inscrições sem cobrança podem voltar à espera.']);
                }

                return $family;
            }
            if (! $charge && ($new || ($previousStatus === StatusInscricao::Espera && $family->status !== StatusInscricao::Cancelado))) {
                $charge = new Lancamento;
                $charge->registration_type = $family->getMorphClass();
                $charge->registration_id = $family->id;
                $charge->categoria_lancamento_id = CategoriaLancamento::where('system_key', $camp ? 'inscricao' : 'contribuicao_equipe_trabalho')->value('id');
                $charge->data = now();
                $charge->user_id = auth()->id();
                $charge->tipo = TipoLacamento::Receita;
                $charge->status = StatusLacamento::Pendente;
                $charge->forma_pagamento = FormaPagamento::NaoPago;
            }
            if ($charge) {
                $charge->nome = ($camp ? 'Família - ' : 'Equipe de trabalho - ').$family->nome;
                if ($camp && $family->status === StatusInscricao::Pendente && $charge->status === StatusLacamento::Cancelado) {
                    $charge->status = StatusLacamento::Pendente;
                }
                $childCount = $camp ? self::childCount($members) : 0;
                $priceChanged = count($previousMembers) !== count($members)
                    || ($camp && $childCount !== self::childCount($previousMembers))
                    || (! $camp && $previousGroup !== $family->grupo_equipe_trabalho_id);
                if ($priceChanged && $charge->exists && $charge->status === StatusLacamento::Pago) {
                    throw ValidationException::withMessages(['data.form_data.familiares' => 'Alterações nos integrantes ou no grupo que afetem a cobrança de uma inscrição quitada exigem um ajuste financeiro.']);
                }
                if ((! $charge->exists || $priceChanged) && $charge->status !== StatusLacamento::Pago) {
                    if ($camp) {
                        $total = $childCount * $settings->valor_acampamento_infantil
                            + (count($members) - $childCount) * $settings->valor_acampamento;
                    } else {
                        $price = $family->grupoEquipeTrabalho?->is_equipe_externa ? $settings->valor_equipe_externa : $settings->valor_equipe_interna;
                        $total = count($members) * $price;
                    }

                    $received = Lancamento::where('cobranca_de', $charge->id)->whereNotNull('cobranca_de')->where('status', StatusLacamento::Pago)->sum('valor');
                    $charge->valor = $total - $received;
                    if ($charge->valor < 0) {
                        throw ValidationException::withMessages(['data.form_data.familiares' => 'Os pagamentos recebidos excedem o novo total da inscrição.']);
                    }
                }
                if ($camp && $family->status === StatusInscricao::Pago) {
                    $charge->status = StatusLacamento::Pago;
                    $charge->forma_pagamento = $family->forma_pagamento;
                } elseif ($camp && $family->status === StatusInscricao::Cancelado && $charge->status !== StatusLacamento::Pago) {
                    $charge->status = StatusLacamento::Cancelado;
                }
                $charge->save();
            }

            return $family;
        });
    }

    private static function childCount(array $members): int
    {
        return count(array_filter($members, function (array $member): bool {
            $age = MemberAge::years($member);

            return $age !== null && $age <= 10;
        }));
    }
}
