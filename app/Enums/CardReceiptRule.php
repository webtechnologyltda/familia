<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CardReceiptRule: string implements HasLabel
{
    case SameDay = 'same_day';
    case FullAfterDays = 'full_after_days';
    case InstallmentSchedule = 'installment_schedule';

    public function getLabel(): string
    {
        return match ($this) {
            self::SameDay => 'Valor total no mesmo dia',
            self::FullAfterDays => 'Valor total após um prazo',
            self::InstallmentSchedule => 'Um repasse por parcela',
        };
    }
}
