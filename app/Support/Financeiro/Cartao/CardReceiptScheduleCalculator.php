<?php

namespace App\Support\Financeiro\Cartao;

use App\Enums\CardDayCountingMode;
use App\Enums\CardReceiptRule;
use Carbon\CarbonImmutable;

class CardReceiptScheduleCalculator
{
    public function __construct(private readonly CardInstallmentCalculator $installments) {}

    /** @return list<array{number: int, total: int, amount: int, expected_at: CarbonImmutable}> */
    public function calculate(
        int $totalInCents,
        int $installmentCount,
        CarbonImmutable $saleDate,
        CardReceiptRule $rule,
        CardDayCountingMode $dayCountingMode,
        int $firstReceiptDays,
        int $receiptIntervalDays,
    ): array {
        if ($rule === CardReceiptRule::SameDay) {
            return [['number' => 1, 'total' => 1, 'amount' => $totalInCents, 'expected_at' => $saleDate]];
        }

        if ($rule === CardReceiptRule::FullAfterDays) {
            return [[
                'number' => 1,
                'total' => 1,
                'amount' => $totalInCents,
                'expected_at' => $this->addDays($saleDate, $firstReceiptDays, $dayCountingMode),
            ]];
        }

        $amounts = $this->installments->split($totalInCents, $installmentCount);

        return array_map(fn (int $index, int $amount): array => [
            'number' => $index + 1,
            'total' => $installmentCount,
            'amount' => $amount,
            'expected_at' => $this->addDays($saleDate, $firstReceiptDays + ($index * $receiptIntervalDays), $dayCountingMode),
        ], array_keys($amounts), $amounts);
    }

    private function addDays(CarbonImmutable $date, int $days, CardDayCountingMode $mode): CarbonImmutable
    {
        return $mode === CardDayCountingMode::BusinessDays ? $date->addWeekdays($days) : $date->addDays($days);
    }
}
