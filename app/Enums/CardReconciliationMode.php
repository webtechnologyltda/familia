<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CardReconciliationMode: string implements HasLabel
{
    case Automatic = 'automatic';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Automatic => 'Automática na data prevista',
            self::Manual => 'Manual',
        };
    }
}
