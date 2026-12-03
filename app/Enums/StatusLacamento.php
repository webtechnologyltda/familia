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

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::Pago => 'success',
            self::Cancelado => 'danger'
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pendente => 'heroicon-o-document-text',
            self::Pago => 'heroicon-o-document-text',
            self::Cancelado => 'heroicon-o-document-text'
        };
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Pago => 'Pago',
            self::Cancelado => 'Cancelado'
        };
    }
}
