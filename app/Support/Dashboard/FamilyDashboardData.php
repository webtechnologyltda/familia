<?php

namespace App\Support\Dashboard;

use App\Enums\StatusInscricao;
use App\Models\Campista;
use App\Support\Campistas\MemberAge;
use App\Support\Campistas\ParishCommunityLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class FamilyDashboardData
{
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
        // The four member charts poll independently. Share one read of the family rosters.
        return Cache::remember('family-dashboard.member-distributions.'.today()->toDateString(), 60, function (): array {
            $counts = ['ages' => [], 'shirts' => [], 'communities' => [], 'retreats' => []];
            $families = Campista::query()->whereIn('status', [StatusInscricao::Pendente, StatusInscricao::Pago])
                ->select(['id', 'form_data'])->lazyById();

            foreach ($families as $family) {
                foreach ((array) ($family->form_data['familiares'] ?? []) as $member) {
                    if (! is_array($member)) {
                        continue;
                    }

                    $size = trim((string) ($member['tamanho_camiseta'] ?? ''));
                    if (mb_strtoupper($size) === 'O') {
                        $size = trim((string) ($member['tamanho_camiseta_outro'] ?? '')) ?: 'Outro';
                    }

                    $labels = [
                        'ages' => $this->ageGroup(MemberAge::years($member)),
                        'shirts' => mb_strtoupper($size) ?: 'Não informado',
                        'communities' => $this->community($member),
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
            }

            ksort($counts['ages'], SORT_NATURAL);
            arsort($counts['shirts']);
            arsort($counts['communities']);
            arsort($counts['retreats']);

            return $counts;
        });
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

    private function community(array $member): string
    {
        $parish = $member['paroquia'] ?? null;
        $community = $member['comunidade'] ?? null;
        $name = is_numeric($parish) ? ParishCommunityLabels::parishLabel($parish, short: true) : $parish;
        $local = (string) $parish === '2'
            ? ($member['outra_comunidade'] ?? null)
            : ParishCommunityLabels::communityLabel($parish, $community, short: true);

        return collect([$name, $local])->filter(fn ($part) => filled($part))->implode(' · ') ?: 'Não informada';
    }
}
