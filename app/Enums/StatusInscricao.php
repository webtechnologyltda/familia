<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum StatusInscricao: int implements HasColor, HasIcon, HasLabel
{
    case Pendente = 0;
    case Pago = 1;
    case Cancelado = 2;
    case Espera = 3;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Pago => 'Pago',
            self::Espera => 'Lista de espera',
            self::Cancelado => 'Cancelado'
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::Pago => 'success',
            self::Espera => 'info',
            self::Cancelado => 'danger'
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pendente => 'heroicon-s-clock',
            self::Pago => 'heroicon-s-check-circle',
            self::Espera => 'heroicon-s-queue-list',
            self::Cancelado => 'heroicon-s-x-circle',
        };
    }
}
