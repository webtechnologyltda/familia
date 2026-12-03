<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CardDayCountingMode: string implements HasLabel
{
    case CalendarDays = 'calendar_days';
    case BusinessDays = 'business_days';

    public function getLabel(): string
    {
        return match ($this) {
            self::CalendarDays => 'Dias corridos',
            self::BusinessDays => 'Dias úteis (segunda a sexta)',
        };
    }
}
