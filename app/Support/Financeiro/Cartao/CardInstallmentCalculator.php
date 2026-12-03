<?php

namespace App\Support\Financeiro\Cartao;

class CardInstallmentCalculator
{
    /** @return list<int> */
    public function split(int $totalInCents, int $installments): array
    {
        if ($totalInCents < 0 || $installments < 1) {
            throw new \InvalidArgumentException('O total deve ser positivo e a quantidade de parcelas maior que zero.');
        }

        $base = intdiv($totalInCents, $installments);
        $remainder = $totalInCents % $installments;

        return array_map(
            fn (int $index): int => $base + ($index < $remainder ? 1 : 0),
            range(0, $installments - 1),
        );
    }
}
