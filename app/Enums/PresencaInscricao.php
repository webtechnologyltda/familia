<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum PresencaInscricao: int implements HasColor, HasIcon, HasLabel
{
    case NaoConfirmada = 0;
    case Confirmada = 1;

    public function getLabel(): string
    {
        return match ($this) {
            self::NaoConfirmada => 'Não confirmada',
            self::Confirmada => 'Confirmada',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::NaoConfirmada => 'heroicon-o-x-circle',
            self::Confirmada => 'heroicon-o-check-circle',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::NaoConfirmada => 'gray',
            self::Confirmada => 'success',
        };
    }
}
