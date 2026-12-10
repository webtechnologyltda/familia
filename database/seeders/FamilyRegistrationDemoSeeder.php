<?php

namespace Database\Seeders;

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Jobs\SendNewRegistrationNotification;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\Tribo;
use App\Support\Campistas\FamilyMemberRole;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\FamilyRegistration;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;

class FamilyRegistrationDemoSeeder extends Seeder
{
    private const COUNT = 50;

    public static function submissionKey(int $index): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, 'familia/demo/fichas-50/'.$index)->toString();
    }

    public function run(): void
    {
        throw_unless(app()->environment('local', 'testing'), 'Simulação disponível apenas em desenvolvimento.');

        $portraits = glob(__DIR__.'/assets/family-registration-demo/*.webp') ?: [];
        throw_if(count($portraits) < 2, 'As fotos fictícias da simulação não estão disponíveis.');

        $faker = Factory::create('pt_BR');

        Queue::fakeFor(fn () => DB::transaction(function () use ($faker, $portraits): void {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $tribes = Tribo::orderBy('id')->pluck('id')->all();
            $alreadySeeded = Campista::query()->whereIn('submission_key', array_map(self::submissionKey(...), range(1, self::COUNT)))
                ->pluck('submission_key')->flip();

            for ($index = 1; $index <= self::COUNT; $index++) {
                $key = self::submissionKey($index);
                if ($alreadySeeded->has($key)) {
                    continue;
                }

                $faker->seed(50000 + $index);
                $status = match ($index % 10) {
                    0 => StatusInscricao::Espera,
                    9 => StatusInscricao::Cancelado,
                    1, 2, 3 => StatusInscricao::Pago,
                    default => StatusInscricao::Pendente,
                };

                $surname = $faker->lastName();
                $entryName = sprintf('%s (Simulação %02d)', $surname, $index);
                $registeredAt = today()->subDays(1 + $index % 28)->setTime(8 + $index % 13, ($index * 7) % 60);
                $family = new Campista;
                $family->submission_key = $key;

                // The real registration path applies capacity and creates its linked charge.
                Date::withTestNow($registeredAt, function () use ($family, $index, $status, $entryName, $surname, $faker, $portraits, $tribes): void {
                    $family = FamilyRegistration::save($family, [
                        'nome' => $entryName,
                        'avatar_url' => $this->portrait($index, $portraits),
                        'status' => $status === StatusInscricao::Pago ? StatusInscricao::Pendente : $status,
                        'tribo_id' => $tribes !== [] && $index % 3 !== 0 ? $tribes[$index % count($tribes)] : null,
                        'form_data' => $this->registrationData($faker, $surname, $index),
                    ]);

                    if ($status === StatusInscricao::Pago && $family->status === StatusInscricao::Pendente) {
                        $method = $faker->randomElement([FormaPagamento::Pix, FormaPagamento::Dinheiro, FormaPagamento::Cartao]);
                        Lancamento::query()->where('registration_type', $family->getMorphClass())
                            ->where('registration_id', $family->getKey())->sole()->update([
                                'status' => StatusLacamento::Pago,
                                'forma_pagamento' => $method,
                            ]);
                        $family->update([
                            'status' => StatusInscricao::Pago,
                            'forma_pagamento' => $method,
                            'dia_pagamento' => now(),
                            'presenca' => $faker->boolean(50),
                        ]);
                    }
                });
            }
        }), [SendNewRegistrationNotification::class]);
    }

    /** @param list<string> $portraits */
    private function portrait(int $index, array $portraits): ?string
    {
        if ($index % 10 === 4) {
            return null;
        }

        $directory = 'foto-formulario/demo-inscricoes/';
        if ($index % 10 === 7) {
            return $directory.sprintf('foto-ausente-%02d.webp', $index);
        }

        $path = $directory.sprintf('familia-%02d.webp', $index);
        $contents = file_get_contents($portraits[($index - 1) % count($portraits)]);
        throw_unless(is_string($contents) && Storage::disk('public')->put($path, $contents), 'Falha ao preparar a foto fictícia.');

        return $path;
    }

    private function registrationData(Generator $faker, string $surname, int $index): array
    {
        $places = [
            ['Navegantes', '88370-000'],
            ['Itajaí', '88301-000'],
            ['Penha', '88385-000'],
            ['Balneário Piçarras', '88380-000'],
            ['Ilhota', '88320-000'],
            ['Blumenau', '89010-000'],
        ];
        [$city, $postalCode] = $faker->randomElement($places);
        $parish = $city === 'Navegantes' ? $faker->numberBetween(0, 1) : 2;

        $familySize = 2 + ($index - 1) % 6;
        $roles = [FamilyMemberRole::REGISTRANT, match ($index % 4) {
            0 => 'Avos',
            1 => 'Filhos',
            2 => 'Conjuge',
            default => 'Irmao',
        }];
        while (count($roles) < $familySize) {
            $roles[] = $faker->randomElement(['Filhos', 'Filhos', 'Filhos', 'Irmao', 'Avos']);
        }

        return [
            'paroquia' => $parish,
            'comunidade' => $parish < 2 ? $faker->randomElement(array_keys(ParishCommunityLabels::communityOptions($parish))) : null,
            'outra_comunidade' => $parish === 2 ? 'Comunidade São Francisco (simulação)' : null,
            'familiares' => array_map(fn (string $role) => $this->member($faker, $surname, $role), $roles),
            'telefone_contato' => sprintf('(47) 90000-%04d', $index),
            'telefone_contato1' => $index % 4 === 0 ? sprintf('(47) 90001-%04d', $index) : null,
            'rua' => $faker->randomElement(['Rua das Acácias', 'Rua do Bosque', 'Rua dos Ipês', 'Rua das Palmeiras', 'Rua dos Pinheiros']),
            'numero' => $faker->numberBetween(1, 500),
            'bairro' => $faker->randomElement(['Centro', 'Jardim do Sol', 'Bela Vista', 'São Domingos']),
            'cidade' => $city,
            'estado' => 'SC',
            'cep' => $postalCode,
            'aceite_termo_inscricao' => true,
            'aceitar_politica_privacidade' => true,
        ];
    }

    private function member(Generator $faker, string $surname, string $role): array
    {
        $sex = $faker->randomElement(['F', 'M']);
        $age = match ($role) {
            'Avos' => $faker->numberBetween(59, 83),
            'Filhos' => $faker->numberBetween(1, 17),
            'Irmao' => $faker->numberBetween(16, 47),
            default => $faker->numberBetween(26, 57),
        };
        $name = $sex === 'F' ? $faker->firstNameFemale() : $faker->firstNameMale();
        $takesMedication = $faker->boolean(9);
        $needsCare = $faker->boolean(12);
        $attended = $age >= 10 && $faker->boolean(30);

        return [
            'nome' => $name.' '.$surname,
            'sexo' => $sex,
            'data_nascimento' => today()->subYearsNoOverflow($age)->subDays($faker->numberBetween(0, 360))->toDateString(),
            'parentesco' => $role,
            'tamanho_camiseta' => $age <= 14 ? (string) max(2, 2 * (int) ceil($age / 2)) : $faker->randomElement(['PP', 'P', 'M', 'G', 'GG', 'EG']),
            'toma_remedio' => $takesMedication,
            'remedio' => $takesMedication ? 'Medicamento fictício informado para a simulação.' : null,
            'medicamento_controlado' => false,
            'tem_recomendacao' => $needsCare,
            'recomendacao' => $needsCare ? $faker->randomElement(['Preferir alimentação sem lactose.', 'Evitar alimentos com amendoim.']) : null,
            'ja_participou_retiro' => $attended,
            'retiros_acampamentos' => $attended ? 'Retiro comunitário (simulação)' : null,
        ];
    }
}
