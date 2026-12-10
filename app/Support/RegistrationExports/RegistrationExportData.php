<?php

namespace App\Support\RegistrationExports;

use App\Models\Campista;
use App\Models\EquipeTrabalho;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Campistas\FamilyLedgerEntries;
use App\Support\Campistas\FamilyMemberRole;
use App\Support\Campistas\MemberAge;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\Tribes\TribeColor;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Support\Collection;

final class RegistrationExportData
{
    private const array IDENTIFICATION = [
        'registration_id' => 'Código da inscrição',
        'family_name' => 'Sobrenome da família',
        'registered_at' => 'Data da inscrição',
        'member_count' => 'Total de integrantes',
        'tribe' => 'Tribo',
        'presence' => 'Presença confirmada',
        'work_group' => 'Grupo da equipe',
        'notes' => 'Observações',
        'photo' => 'Foto da família',
    ];

    private const array CONTACT = [
        'contact_phone' => 'Telefone de contato',
        'contact_phone_2' => 'Segundo telefone',
        'cep' => 'CEP',
        'street' => 'Rua',
        'street_number' => 'Número',
        'reference' => 'Ponto de referência',
        'neighborhood' => 'Bairro',
        'city' => 'Cidade',
        'state' => 'Estado',
    ];

    private const array PARTICIPATION = [
        'parish' => 'Paróquia',
        'community' => 'Comunidade',
        'other_community' => 'Outra paróquia ou comunidade',
        'previous_communities' => 'Paróquias e comunidades anteriores',
        'terms' => 'Aceitou os termos de inscrição',
        'privacy' => 'Aceitou a política de privacidade',
    ];

    private const array MEMBERS = [
        'member_name' => 'Nome do integrante',
        'birth_date' => 'Data de nascimento',
        'age' => 'Idade',
        'relationship' => 'Vínculo com o responsável',
        'sex' => 'Sexo',
        'shirt_size' => 'Tamanho da camiseta',
        'other_shirt_size' => 'Outro tamanho de camiseta',
        'previous_retreat' => 'Já participou de retiro ou acampamento',
        'retreat_details' => 'Retiros ou acampamentos anteriores',
    ];

    private const array HEALTH = [
        'takes_medication' => 'Usa medicamento',
        'medication' => 'Medicamentos e horários',
        'controlled_medication' => 'Usa medicamento controlado',
        'controlled_medication_notes' => 'Medicamento controlado e cuidados',
        'has_recommendation' => 'Tem recomendação ou cuidado especial',
        'recommendation' => 'Recomendação ou cuidado especial',
    ];

    private const array PAYMENTS = [
        'status' => 'Situação da inscrição',
        'payment_method' => 'Forma de pagamento',
        'payment_date' => 'Data de pagamento',
        'payment_total' => 'Valor da cobrança',
        'payment_paid' => 'Valor pago da cobrança',
        'payment_outstanding' => 'Saldo da cobrança',
        'ledger_entries' => 'Lançamentos vinculados',
    ];

    private const array LEDGER = [
        'payment_total' => true,
        'payment_paid' => true,
        'payment_outstanding' => true,
        'ledger_entries' => true,
    ];

    public static function groups(User $user): array
    {
        $groups = [
            'Identificação' => self::IDENTIFICATION,
            'Contato e endereço' => self::CONTACT,
            'Participação' => self::PARTICIPATION,
            'Integrantes' => self::MEMBERS,
        ];

        if ($user->can('report_health')) {
            $groups['Saúde'] = self::HEALTH;
        }

        if ($user->can('viewAny', Lancamento::class)) {
            $groups['Pagamento'] = self::PAYMENTS;
        }

        return $groups;
    }

    public static function columns(User $user): array
    {
        return array_merge(...array_values(self::groups($user)));
    }

    /** @return list<string> */
    public static function defaults(User $user): array
    {
        return array_keys(array_diff_key(
            self::columns($user),
            self::HEALTH + self::PAYMENTS + ['terms' => true, 'privacy' => true],
        ));
    }

    /** @param list<string> $selected */
    public static function selectedColumns(User $user, array $selected): array
    {
        $available = self::columns($user);
        $columns = [];
        foreach ($selected as $key) {
            abort_unless(is_string($key) && isset($available[$key]), 403);
            $columns[$key] = $available[$key];
        }

        return $columns;
    }

    public static function familyColumns(array $columns): array
    {
        return array_diff_key($columns, self::MEMBERS + self::HEALTH);
    }

    public static function memberColumns(array $columns): array
    {
        return array_intersect_key($columns, self::MEMBERS + self::HEALTH);
    }

    /**
     * @param iterable<Campista|EquipeTrabalho> $records
     * @return iterable<array{type: string, photo: ?string, tribe_color: ?string, family: array, members: list<array>}>
     */
    public static function records(User $user, iterable $records, array $columns): iterable
    {
        abort_unless($user->canExportRegistrations(), 403);

        $columns = self::selectedColumns($user, array_keys($columns));
        $familyColumns = self::familyColumns($columns);
        $memberColumns = self::memberColumns($columns);
        $emptyFamily = array_fill_keys(array_keys($familyColumns), null);
        $emptyMember = array_fill_keys(array_keys($memberColumns), null);
        $includeHealth = array_intersect_key($columns, self::HEALTH) !== [];
        $includePayments = array_intersect_key($columns, self::PAYMENTS) !== [];
        $includeLedger = array_intersect_key($columns, self::LEDGER) !== [];
        if ($records instanceof Collection) {
            abort_unless($records->every(fn ($record): bool => self::canExport($user, $record)), 403);
        }

        $ledger = $includeLedger && $records instanceof Collection ? self::entriesByRegistration($user, $records) : null;

        if ($records instanceof ModelCollection) {
            if (isset($familyColumns['tribe'])) {
                $records->loadMissing('tribo');
            }

            if (isset($familyColumns['work_group'])) {
                $records->filter(fn ($record): bool => $record instanceof EquipeTrabalho)->loadMissing('grupoEquipeTrabalho');
            }
        }

        foreach ($records as $record) {
            if (! $records instanceof Collection) {
                abort_unless(self::canExport($user, $record), 403);
            }

            $form = ParishCommunityLabels::familyParticipation((array) ($record->form_data ?? []));
            $members = array_values(array_filter((array) ($form['familiares'] ?? []), 'is_array'));
            $photo = isset($familyColumns['photo']) ? self::photo($record->avatar_url) : null;
            $family = self::familyValues($record, $form, count($members), $photo, $familyColumns);
            if ($includePayments) {
                $entries = collect();
                if ($includeLedger) {
                    $byType = $ledger ?? self::entriesByRegistration($user, collect([$record]));
                    $type = $record instanceof Campista ? Campista::class : EquipeTrabalho::class;
                    $entries = $byType[$type]->get($record->getKey(), collect());
                }

                $family += self::paymentValues($record, $entries);
            }

            yield [
                'type' => $record instanceof Campista ? 'Família' : 'Equipe de trabalho',
                'photo' => $photo,
                'tribe_color' => filled($family['tribe']) ? TribeColor::forTribe($record->tribo) : null,
                'family' => array_replace($emptyFamily, array_intersect_key($family, $familyColumns)),
                'members' => $memberColumns === [] ? [] : array_map(
                    fn (array $member): array => array_replace($emptyMember, array_intersect_key(self::memberValues($member, $includeHealth), $memberColumns)),
                    $members,
                ),
            ];
        }
    }

    public static function rows(iterable $projectedRecords): iterable
    {
        foreach ($projectedRecords as $record) {
            foreach ($record['members'] ?: [[]] as $member) {
                yield $record['family'] + $member;
            }
        }
    }

    private static function canExport(User $user, Campista|EquipeTrabalho $record): bool
    {
        return $user->can('export', $record::class) && $user->can('view', $record);
    }

    private static function familyValues(
        Campista|EquipeTrabalho $record,
        array $form,
        int $memberCount,
        ?string $photo,
        array $columns,
    ): array {
        $parish = self::text($form['paroquia'] ?? null);
        $community = self::text($form['comunidade'] ?? null);

        return [
            'registration_id' => $record->getKey(),
            'family_name' => $record->nome,
            'registered_at' => $record->created_at?->format('d/m/Y'),
            'member_count' => $memberCount,
            'tribe' => isset($columns['tribe']) ? $record->tribo?->cor : null,
            'presence' => $record instanceof Campista ? self::answer($record->presenca) : null,
            'work_group' => isset($columns['work_group']) && $record instanceof EquipeTrabalho ? $record->grupoEquipeTrabalho?->nome : null,
            'notes' => $record instanceof Campista ? $record->observacoes : $record->descricao,
            'photo' => $photo !== null ? 'Sim' : 'Não',
            'contact_phone' => self::text($form['telefone_contato'] ?? null) ?? self::text($form['telefone_campista'] ?? null),
            'contact_phone_2' => self::text($form['telefone_contato1'] ?? null) ?? self::text($form['telefone_reponsavel'] ?? null),
            'cep' => self::text($form['cep'] ?? null),
            'street' => self::text($form['rua'] ?? null),
            'street_number' => self::text($form['numero'] ?? null),
            'reference' => self::text($form['ponto_referencia'] ?? null),
            'neighborhood' => self::text($form['bairro'] ?? null),
            'city' => self::text($form['cidade'] ?? null),
            'state' => self::text($form['estado'] ?? null),
            'parish' => is_numeric($parish) ? ParishCommunityLabels::parishLabel($parish) : $parish,
            'community' => ParishCommunityLabels::communityLabel($parish, $community),
            'other_community' => self::text($form['outra_comunidade'] ?? null),
            'previous_communities' => self::textList($form['participacoes_anteriores'] ?? null),
            'terms' => self::answer($form['aceite_termo_inscricao'] ?? null),
            'privacy' => self::answer($form['aceitar_politica_privacidade'] ?? null),
        ];
    }

    private static function memberValues(array $member, bool $includeHealth): array
    {
        $birth = self::date($member['data_nascimento'] ?? $member['data_nacimento'] ?? null);
        if ($birth !== null) {
            $member['data_nascimento'] = $birth->format('Y-m-d');
        }

        $shirt = self::text($member['tamanho_camiseta'] ?? null);
        $sex = self::text($member['sexo'] ?? null);
        $previousRetreat = self::answer($member['ja_participou_retiro'] ?? null);
        $values = [
            'member_name' => self::text($member['nome'] ?? null),
            'birth_date' => $birth?->format('d/m/Y'),
            'age' => MemberAge::years($member),
            'relationship' => FamilyMemberRole::label(self::text($member['parentesco'] ?? null)),
            'sex' => match (mb_strtolower($sex ?? '')) {
                'm', 'masculino' => 'Masculino',
                'f', 'feminino' => 'Feminino',
                default => $sex,
            },
            'shirt_size' => $shirt === 'O' ? 'Outro' : $shirt,
            'other_shirt_size' => self::text($member['tamanho_camiseta_outro'] ?? null),
            'previous_retreat' => $previousRetreat,
            'retreat_details' => $previousRetreat === 'Não' ? null
                : self::textList($member['retiros_acampamentos'] ?? $member['retiro_que_participou'] ?? null),
        ];

        return $includeHealth ? $values + self::healthValues($member) : $values;
    }

    private static function healthValues(array $member): array
    {
        $medication = self::answer($member['toma_remedio'] ?? null);
        $controlled = $medication !== 'Não' ? self::answer($member['medicamento_controlado'] ?? null) : null;
        $recommendation = self::answer($member['tem_recomendacao'] ?? null);

        return [
            'takes_medication' => $medication,
            'medication' => $medication === 'Não' ? null : self::text($member['remedio'] ?? null),
            'controlled_medication' => $controlled,
            'controlled_medication_notes' => $medication === 'Não' || $controlled === 'Não' ? null
                : self::text($member['medicamento_controlado_observacao'] ?? null),
            'has_recommendation' => $recommendation,
            'recommendation' => $recommendation === 'Não' ? null : self::text($member['recomendacao'] ?? null),
        ];
    }

    private static function entriesByRegistration(User $user, Collection $records): array
    {
        $familyIds = $records->filter(fn ($record): bool => $record instanceof Campista)->pluck('id')->values()->all();
        $teamIds = $records->filter(fn ($record): bool => $record instanceof EquipeTrabalho)->pluck('id')->values()->all();

        return [
            Campista::class => FamilyLedgerEntries::visibleByFamily($user, $familyIds),
            EquipeTrabalho::class => $teamIds === [] ? collect()
                : Lancamento::query()->where('registration_type', (new EquipeTrabalho)->getMorphClass())
                    ->whereIntegerInRaw('registration_id', $teamIds)->withSum('payments', 'valor')->get()
                    ->filter(fn (Lancamento $entry): bool => $user->can('view', $entry))->groupBy('registration_id'),
        ];
    }

    private static function paymentValues(Campista|EquipeTrabalho $record, Collection $entries): array
    {
        $charge = $entries->first(fn (Lancamento $entry): bool => $entry->registration_type === $record->getMorphClass()
            && (string) $entry->registration_id === (string) $record->getKey());

        return [
            'status' => $record->status?->getLabel(),
            'payment_method' => $record instanceof Campista ? $record->forma_pagamento?->getLabel() : null,
            'payment_date' => $record instanceof Campista ? $record->dia_pagamento?->format('d/m/Y') : null,
            'payment_total' => $charge === null ? null : $charge->totalAmount() / 100,
            'payment_paid' => $charge === null ? null : $charge->paidAmount() / 100,
            'payment_outstanding' => $charge === null ? null : $charge->outstandingAmount() / 100,
            'ledger_entries' => $entries->isEmpty() ? null : $entries->pluck('id')->implode(', '),
        ];
    }

    private static function photo(?string $path): ?string
    {
        return $path !== null && ! str_contains($path, '\\')
            && preg_match('~\Afoto-formulario/(?:[^/\x00-\x1f]+/)*[^/\x00-\x1f]+\.(?:jpe?g|png|webp)\z~i', $path)
            && array_intersect(explode('/', $path), ['.', '..']) === []
            ? $path
            : null;
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function textList(mixed $value): ?string
    {
        if (! is_array($value)) {
            return self::text($value);
        }

        $values = array_filter(array_map(self::text(...), $value), fn (?string $part): bool => $part !== null);

        return $values === [] ? null : implode(' · ', $values);
    }

    private static function answer(mixed $value): ?string
    {
        return match ($value) {
            true, 1, '1' => 'Sim',
            false, 0, '0' => 'Não',
            default => null,
        };
    }

    private static function date(mixed $value): ?DateTimeInterface
    {
        if (! is_string($value) || preg_match('~\A(?:\d{4}-\d{2}-\d{2}|\d{2}/\d{2}/\d{4})\z~', $value) !== 1) {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }
}
