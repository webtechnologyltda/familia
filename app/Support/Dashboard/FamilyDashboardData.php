<?php

namespace App\Support\Dashboard;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use App\Support\Campistas\MemberAge;
use App\Support\Campistas\ParishCommunityLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FamilyDashboardData
{
    private const int CHILD_POPULATION_MAX_AGE = 10;

    public function registrationsByDay(): array
    {
        $today = today();
        $first = $today->copy()->subDays(29);
        $counts = Campista::query()
            ->whereBetween('created_at', [$first, $today->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')->pluck('total', 'day');

        $days = [];
        for ($day = $first->copy(); $day <= $today; $day->addDay()) {
            $days[$day->format('d/m')] = (int) $counts->get($day->toDateString(), 0);
        }

        return $days;
    }

    /** @return array{cities: list<array{city: string, state: string, total: int, lat: ?float, lng: ?float}>, unmapped: int} */
    public function registrationOrigins(): array
    {
        $gazetteer = json_decode(file_get_contents(resource_path('data/brazil-municipalities.json')), true, flags: JSON_THROW_ON_ERROR);
        $states = [];
        foreach ($gazetteer['states'] as $abbreviation => $name) {
            $states[self::locationKey($name)] = $abbreviation;
        }

        $municipalities = [];
        $uniqueCities = [];
        foreach ($gazetteer['municipalities'] as $municipality) {
            [$city, $state] = $municipality;
            $cityKey = self::locationKey($city);
            $municipalities[$state][$cityKey] = $municipality;
            $uniqueCities[$cityKey] = array_key_exists($cityKey, $uniqueCities) ? null : $municipality;
        }

        $origins = Campista::query()
            ->select('form_data->cidade as city', 'form_data->estado as state')
            ->selectRaw('count(*) as total')
            ->groupBy('city', 'state')
            ->toBase()->get();

        $cities = [];
        $unmapped = 0;
        foreach ($origins as $origin) {
            $city = self::locationText($origin->city);
            $state = self::locationText($origin->state);
            $state = $states[self::locationKey($state)] ?? mb_strtoupper($state);
            $cityKey = self::locationKey($city);
            $municipality = $state === ''
                ? ($uniqueCities[$cityKey] ?? null)
                : ($municipalities[$state][$cityKey] ?? null);

            if ($municipality === null) {
                $unmapped += (int) $origin->total;
            }

            [$city, $state, $lat, $lng] = $municipality ?? ($cityKey === ''
                ? ['Cidade não informada', '', null, null]
                : [$city, $state, null, null]);

            $key = $cityKey.'|'.$state;
            $total = ($cities[$key]['total'] ?? 0) + (int) $origin->total;
            $cities[$key] = compact('city', 'state', 'total', 'lat', 'lng');
        }

        usort($cities, fn (array $a, array $b): int => ($b['total'] <=> $a['total'])
            ?: strcmp($a['city'], $b['city'])
            ?: strcmp($a['state'], $b['state']));

        return ['cities' => $cities, 'unmapped' => $unmapped];
    }

    private static function locationText(mixed $value): string
    {
        $text = trim((string) $value);

        return strtolower($text) === 'null' ? '' : $text;
    }

    private static function locationKey(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($value)));
    }

    public function checkIns(): array
    {
        $confirmed = Campista::where('status', StatusInscricao::Pago)
            ->selectRaw('COUNT(*) as total, COUNT(CASE WHEN presenca THEN 1 END) as present')
            ->toBase()->first();

        return [
            'Aguardando chegada' => (int) $confirmed->total - (int) $confirmed->present,
            'Presença confirmada' => (int) $confirmed->present,
        ];
    }

    public function tribes(): Collection
    {
        return Campista::query()
            ->leftJoin('tribos', 'campistas.tribo_id', '=', 'tribos.id')
            ->whereIn('campistas.status', [StatusInscricao::Pendente, StatusInscricao::Pago])
            ->select('tribos.cor', 'tribos.cor_hex')->selectRaw('COUNT(*) as total')
            ->groupBy('tribos.cor', 'tribos.cor_hex')->orderByDesc('total')->orderBy('tribos.cor')
            ->toBase()->get();
    }

    public function memberDistributions(): array
    {
        return $this->rosterStatistics()['distributions'];
    }

    public function population(): array
    {
        return $this->rosterStatistics()['population'];
    }

    private function rosterStatistics(): array
    {
        // Share one read of the family rosters across the dashboard and its independently polled charts.
        return Cache::remember('family-dashboard.roster-statistics.'.today()->toDateString(), 60, function (): array {
            $counts = ['ages' => [], 'shirts' => [], 'communities' => [], 'retreats' => []];
            $population = [
                'participants' => 0,
                'families' => 0,
                'without_roster' => 0,
                'family_sizes' => [],
                'children' => 0,
                'adolescents' => 0,
                'adults' => 0,
                'unknown_age' => 0,
                'men' => 0,
                'women' => 0,
                'unknown_gender' => 0,
                'age_limit' => self::CHILD_POPULATION_MAX_AGE,
            ];
            $families = Campista::query()->whereIn('status', [StatusInscricao::Pendente, StatusInscricao::Pago])
                ->select(['id', 'form_data'])->lazyById();

            foreach ($families as $family) {
                $form = ParishCommunityLabels::familyParticipation($family->form_data ?? []);
                $community = ParishCommunityLabels::familyLabel($form, short: true);
                $counts['communities'][$community] = ($counts['communities'][$community] ?? 0) + 1;
                $familySize = 0;
                foreach ((array) ($form['familiares'] ?? []) as $member) {
                    if (! is_array($member)) {
                        continue;
                    }

                    $familySize++;
                    $age = MemberAge::years($member);
                    $population[$this->populationAgeGroup($age)]++;
                    $population[$this->genderGroup($member['sexo'] ?? null)]++;

                    $size = trim((string) ($member['tamanho_camiseta'] ?? ''));
                    if (mb_strtoupper($size) === 'O') {
                        $size = trim((string) ($member['tamanho_camiseta_outro'] ?? '')) ?: 'Outro';
                    }

                    $labels = [
                        'ages' => $this->ageGroup($age),
                        'shirts' => mb_strtoupper($size) ?: 'Não informado',
                        'retreats' => match ($member['ja_participou_retiro'] ?? null) {
                            true, 1, '1' => 'Já participou',
                            false, 0, '0' => 'Primeira participação',
                            default => 'Não informado',
                        },
                    ];
                    foreach ($labels as $chart => $label) {
                        $counts[$chart][$label] = ($counts[$chart][$label] ?? 0) + 1;
                    }
                }

                if ($familySize === 0) {
                    $population['without_roster']++;

                    continue;
                }

                $population['families']++;
                $population['participants'] += $familySize;
                $population['family_sizes'][$familySize] = ($population['family_sizes'][$familySize] ?? 0) + 1;
            }

            ksort($counts['ages'], SORT_NATURAL);
            arsort($counts['shirts']);
            arsort($counts['communities']);
            arsort($counts['retreats']);

            ksort($population['family_sizes'], SORT_NUMERIC);
            $population['average'] = $population['families'] > 0
                ? (float) ($population['participants'] / $population['families'])
                : 0.0;

            return ['distributions' => $counts, 'population' => $population];
        });
    }

    private function populationAgeGroup(?int $age): string
    {
        return match (true) {
            $age === null => 'unknown_age',
            $age <= self::CHILD_POPULATION_MAX_AGE => 'children',
            $age < 18 => 'adolescents',
            default => 'adults',
        };
    }

    private function genderGroup(mixed $gender): string
    {
        return match (is_string($gender) ? mb_strtolower(trim($gender)) : null) {
            'm', 'masculino' => 'men',
            'f', 'feminino' => 'women',
            default => 'unknown_gender',
        };
    }

    private function ageGroup(?int $age): string
    {
        return match (true) {
            $age === null => 'Não informada',
            $age <= 11 => '0–11 anos',
            $age <= 17 => '12–17 anos',
            $age <= 29 => '18–29 anos',
            $age <= 59 => '30–59 anos',
            default => '60 anos ou mais',
        };
    }
}
