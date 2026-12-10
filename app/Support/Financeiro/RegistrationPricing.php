<?php

namespace App\Support\Financeiro;

use App\Settings\GeneralSettings;
use App\Support\Campistas\MemberAge;

final class RegistrationPricing
{
    public function __construct(private readonly GeneralSettings $settings) {}

    public function childCount(array $members): int
    {
        return count(array_filter($members, $this->usesChildRate(...)));
    }

    /** @return array{child: bool, amount: int} */
    public function familyMemberRate(array $member): array
    {
        $child = $this->usesChildRate($member);

        return [
            'child' => $child,
            'amount' => $child ? $this->settings->valor_acampamento_infantil : $this->settings->valor_acampamento,
        ];
    }

    public function familyTotal(array $members): int
    {
        return array_sum(array_map(fn (array $member): int => $this->familyMemberRate($member)['amount'], $members));
    }

    public function teamMemberPrice(bool $external): int
    {
        return $external ? $this->settings->valor_equipe_externa : $this->settings->valor_equipe_interna;
    }

    private function usesChildRate(array $member): bool
    {
        $age = MemberAge::years($member);

        return $age !== null && $age <= $this->settings->idade_maxima_valor_infantil;
    }
}
