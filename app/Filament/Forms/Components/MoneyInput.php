<?php

namespace App\Filament\Forms\Components;

use App\Support\Financeiro\BRL;
use Closure;
use Filament\Forms\Components\TextInput;

class MoneyInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->prefix('R$')->inputMode('numeric')->placeholder('0,00')
            ->extraAlpineAttributes([
                'x-on:input.capture' => <<<'JS'
                    const digits = $el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    if (!digits) {
                        $el.value = '';
                    } else {
                        const padded = digits.padStart(3, '0');
                        const reais = padded.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                        $el.value = reais + ',' + padded.slice(-2);
                        $el.setSelectionRange($el.value.length, $el.value.length);
                    }
                    JS,
            ])
            ->formatStateUsing(fn ($state) => $state === null ? null : BRL::format(abs((int) $state)))
            ->dehydrateStateUsing(fn ($state) => BRL::parse($state))
            ->rule(static fn () => static function (string $attribute, mixed $value, Closure $fail): void {
                if (BRL::parse($value) === null) {
                    $fail('Informe um valor em reais com duas casas decimais, como 1.234,56.');
                }
            });
    }

    public function centsBetween(int $min, int $max): static
    {
        return $this->rule(static fn () => static function (string $attribute, mixed $value, Closure $fail) use ($min, $max): void {
            $cents = BRL::parse($value);
            if ($cents !== null && ($cents < $min || $cents > $max)) {
                $fail('Informe um valor entre R$ '.BRL::format($min).' e R$ '.BRL::format($max).'.');
            }
        });
    }
}
