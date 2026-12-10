<?php

namespace Database\Seeders;

use App\Enums\FormaPagamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLacamento;
use App\Jobs\SendNewRegistrationNotification;
use App\Models\Campista;
use App\Models\Lancamento;
use App\Models\Tribo;
use App\Support\Campistas\ParishCommunityLabels;
use App\Support\FamilyRegistration;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Ramsey\Uuid\Uuid;

class FamilyReportDemoSeeder extends Seeder
{
    private const TARGET = 120;

    public function run(): void
    {
        throw_unless(app()->environment('local', 'testing'), 'Simulação disponível apenas em desenvolvimento.');

        Queue::fakeFor(fn () => DB::transaction(function () {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $this->renameOriginalExamples();

            $remaining = self::TARGET - Campista::count();
            if ($remaining <= 0) {
                return;
            }

            $tribes = collect(['Azul' => '#2563eb', 'Verde' => '#15803d', 'Amarela' => '#ca8a04', 'Vermelha' => '#dc2626'])
                ->map(fn ($hex, $color) => Tribo::firstOrCreate(['cor' => $color], ['cor_hex' => $hex])->id)->values();
            $faker = Factory::create('pt_BR');
            $today = today();

            for ($i = 0; $remaining > 0; $i++) {
                $key = Uuid::uuid5(Uuid::NAMESPACE_URL, 'familia/cenario-120/'.$i)->toString();
                if (Campista::where('submission_key', $key)->exists()) {
                    continue;
                }

                $faker->seed(120000 + $i);
                $surname = $faker->lastName();
                do {
                    $secondSurname = $faker->lastName();
                } while ($surname === $secondSurname);
                $surname .= ' '.$secondSurname;
                $status = match (true) {
                    $i % 20 < 12 => StatusInscricao::Pago,
                    $i % 20 < 17 => StatusInscricao::Pendente,
                    $i % 20 < 19 => StatusInscricao::Espera,
                    default => StatusInscricao::Cancelado,
                };
                $date = $today->copy()->subDays($faker->numberBetween(1, 35))
                    ->setTime($faker->numberBetween(8, 21), $faker->numberBetween(0, 59));
                $family = new Campista;
                $family->submission_key = $key;
                $data = [
                    'nome' => $surname,
                    'status' => $status === StatusInscricao::Pago ? StatusInscricao::Pendente : $status,
                    'form_data' => $this->familyData($faker, $surname),
                ];
                Date::withTestNow($date, function () use ($family, $data, $status, $tribes, $faker) {
                    $family = FamilyRegistration::save($family, $data);
                    if ($status === StatusInscricao::Pago && $family->status !== StatusInscricao::Espera) {
                        $method = $faker->randomElement([FormaPagamento::Pix, FormaPagamento::Pix, FormaPagamento::Cartao, FormaPagamento::Dinheiro]);
                        Lancamento::query()->where('registration_type', $family->getMorphClass())
                            ->where('registration_id', $family->getKey())->sole()->update([
                                'status' => StatusLacamento::Pago,
                                'forma_pagamento' => $method,
                            ]);
                        $family->update([
                            'status' => StatusInscricao::Pago,
                            'forma_pagamento' => $method,
                            'dia_pagamento' => today(),
                            'tribo_id' => $faker->randomElement($tribes->all()),
                            'presenca' => $faker->boolean(65),
                        ]);
                    }
                });
                $remaining--;
            }
        }), [SendNewRegistrationNotification::class]);
    }

    private function renameOriginalExamples(): void
    {
        foreach (['Almeida', 'Duarte', 'Medeiros', 'Barbosa', 'Ramos'] as $surname) {
            $key = Uuid::uuid5(Uuid::NAMESPACE_URL, 'familia/demo/relatorios/'.$surname)->toString();
            $oldName = $surname.' (simulação)';
            $family = Campista::where('submission_key', $key)->where('nome', $oldName)->first();
            if ($family) {
                $family->update(['nome' => $surname]);
                Lancamento::where('registration_type', $family->getMorphClass())->where('registration_id', $family->id)
                    ->where('nome', 'Família - '.$oldName)->update(['nome' => 'Família - '.$surname]);
            }
        }
    }

    private function familyData(Generator $faker, string $surname): array
    {
        $city = $faker->randomElement(['Navegantes', 'Navegantes', 'Navegantes', 'Navegantes', 'Itajaí', 'Itajaí', 'Penha', 'Balneário Piçarras', 'Ilhota', 'Blumenau']);
        $cep = ['Navegantes' => '88370-000', 'Itajaí' => '88301-000', 'Penha' => '88385-000', 'Balneário Piçarras' => '88380-000', 'Ilhota' => '88320-000', 'Blumenau' => '89010-000'][$city];
        $parish = $city === 'Navegantes' ? $faker->numberBetween(0, 1) : 2;
        $community = $parish < 2 ? $faker->randomElement(array_keys(ParishCommunityLabels::communityOptions($parish))) : null;

        $roles = $faker->randomElement([
            ['Mãe', 'Pai'], ['Mãe', 'Filhos'], ['Pai', 'Filhos', 'Filhos'], ['Mãe', 'Pai', 'Filhos'],
            ['Mãe', 'Pai', 'Filhos', 'Filhos'], ['Mãe', 'Pai', 'Filhos', 'Filhos', 'Filhos'], ['Mãe', 'Avos', 'Filhos'],
        ]);
        $members = [];
        foreach ($roles as $role) {
            $age = match ($role) {
                'Filhos' => $faker->numberBetween(2, 16),
                'Avos' => $faker->numberBetween(64, 79),
                default => $faker->numberBetween(35, 50),
            };
            $firstName = match ($role) {
                'Mãe' => $faker->firstNameFemale(),
                'Pai' => $faker->firstNameMale(),
                default => $faker->firstName(),
            };
            $existingNames = array_column($members, 'nome');
            while (in_array($firstName.' '.$surname, $existingNames, true)) {
                $firstName = $faker->firstName();
            }
            $note = $faker->boolean(8) ? $faker->randomElement(['Alimentação sem lactose.', 'Evitar alimentos com amendoim.']) : null;
            $members[] = [
                'nome' => $firstName.' '.$surname, 'data_nascimento' => today()->subYearsNoOverflow($age)->subDays($faker->numberBetween(0, 364))->toDateString(), 'parentesco' => $role,
                'tamanho_camiseta' => $age <= 14 ? (string) (2 * ceil($age / 2)) : $faker->randomElement(['P', 'M', 'G', 'GG']),
                'toma_remedio' => false, 'tem_recomendacao' => $note !== null, 'recomendacao' => $note,
                'ja_participou_retiro' => $age >= 13 && $faker->boolean(),
            ];
        }

        return [
            'paroquia' => $parish, 'comunidade' => $community, 'outra_comunidade' => $parish === 2 ? 'Comunidade do Centro' : null,
            'familiares' => $members, 'telefone_contato' => $faker->numerify('(47) 9####-####'),
            'rua' => 'Rua '.$faker->randomElement(['das Acácias', 'dos Ipês', 'São José', 'das Palmeiras', 'das Flores', 'do Bosque', 'Santo Antônio']),
            'numero' => $faker->numberBetween(12, 980), 'bairro' => $city === 'Navegantes' ? $faker->randomElement(['Gravatá', 'Centro', 'São Domingos', 'Machados']) : 'Centro',
            'cidade' => $city, 'estado' => 'SC', 'cep' => $cep,
            'aceite_termo_inscricao' => true, 'aceitar_politica_privacidade' => true,
        ];
    }
}
