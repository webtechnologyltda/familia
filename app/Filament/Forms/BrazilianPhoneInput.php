<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

class BrazilianPhoneInput
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->tel()
            ->inputMode('tel')
            ->placeholder('(99) 9 9999-9999')
            ->mask(RawJs::make(<<<'JS'
                /^\d{2}[2-5]\d{7}$/.test($input.replace(/\D/g, ''))
                    ? '(99) 9999-9999'
                    : '(99) 9 9999-9999'
                JS))
            ->formatStateUsing(function (?string $state): ?string {
                $digits = preg_replace('/\D/', '', $state ?? '');

                return preg_match('/^55(\d{10,11})$/', $digits, $match) ? $match[1] : $state;
            })
            ->extraInputAttributes([
                'x-on:paste' => <<<'JS'
                    const digits = $event.clipboardData.getData('text').replace(/\D/g, '')
                    if (/^55\d{10,11}$/.test(digits)) {
                        $event.preventDefault()
                        $el.value = digits.slice(2)
                        $el.dispatchEvent(new Event('input', { bubbles: true }))
                    }
                    JS,
            ]);
    }
}
