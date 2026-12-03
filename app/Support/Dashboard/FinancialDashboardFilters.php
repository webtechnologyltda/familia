<?php

namespace App\Support\Dashboard;

use App\Enums\CardReceiptStatus;
use App\Enums\CardReconciliationMode;
use App\Enums\FormaPagamento;
use App\Enums\StatusLacamento;
use App\Enums\TipoLacamento;
use BackedEnum;
use Carbon\CarbonImmutable;

class FinancialDashboardFilters
{
    /** @param array<string, mixed> $filters */
    public static function startDate(array $filters): ?CarbonImmutable
    {
        return self::date($filters['data_inicio'] ?? null)?->startOfDay();
    }

    /** @param array<string, mixed> $filters */
    public static function endDate(array $filters): ?CarbonImmutable
    {
        return self::date($filters['data_fim'] ?? null)?->endOfDay();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    public static function statusValues(array $filters): array
    {
        $statuses = self::integerList($filters['status'] ?? []);

        return $statuses === []
            ? [StatusLacamento::Pago->value]
            : $statuses;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    public static function typeValues(array $filters): array
    {
        return self::integerList($filters['tipo'] ?? [], TipoLacamento::class);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    public static function categoryIds(array $filters): array
    {
        return self::integerList($filters['categoria_lancamento_id'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    public static function paymentMethodValues(array $filters): array
    {
        return self::integerList($filters['forma_pagamento'] ?? [], FormaPagamento::class);
    }

    /** @param array<string, mixed> $filters
     * @return list<string>
     */
    public static function cardReceiptStatusValues(array $filters): array
    {
        return self::stringEnumList($filters['status_recebimento_cartao'] ?? [], CardReceiptStatus::class);
    }

    /** @param array<string, mixed> $filters
     * @return list<string>
     */
    public static function cardReconciliationModeValues(array $filters): array
    {
        return self::stringEnumList($filters['modo_conciliacao_cartao'] ?? [], CardReconciliationMode::class);
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  class-string<BackedEnum>|null  $enum
     * @return list<int>
     */
    private static function integerList(mixed $values, ?string $enum = null): array
    {
        $values = is_array($values) ? $values : [$values];

        return collect($values)
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->map(function (mixed $value) use ($enum): ?int {
                if ($value instanceof BackedEnum) {
                    return (int) $value->value;
                }

                if (! is_numeric($value)) {
                    return null;
                }

                if ($enum !== null) {
                    $case = $enum::tryFrom((int) $value);

                    return $case instanceof BackedEnum ? (int) $case->value : null;
                }

                return (int) $value;
            })
            ->filter(fn (?int $value): bool => $value !== null)
            ->values()
            ->all();
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     * @return list<string>
     */
    private static function stringEnumList(mixed $values, string $enum): array
    {
        $values = is_array($values) ? $values : [$values];

        return collect($values)
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->map(function (mixed $value) use ($enum): ?string {
                if ($value instanceof $enum) {
                    return (string) $value->value;
                }

                $case = is_string($value) ? $enum::tryFrom($value) : null;

                return $case instanceof BackedEnum ? (string) $case->value : null;
            })
            ->filter()
            ->values()
            ->all();
    }
}
