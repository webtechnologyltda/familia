<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum StatusLacamento: int implements HasColor, HasIcon, HasLabel
{
    case Pendente = 0;
    case Pago = 1;
    case Cancelado = 2;
    case Parcial = 3;

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::Pago => 'success',
            self::Cancelado => 'danger',
            self::Parcial => 'info',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pendente => 'heroicon-o-clock',
            self::Pago => 'heroicon-o-check-circle',
            self::Cancelado => 'heroicon-o-x-circle',
            self::Parcial => 'heroicon-o-chart-pie',
        };
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Pago => 'Pago',
            self::Cancelado => 'Cancelado',
            self::Parcial => 'Parcialmente pago',
        };
    }
}
