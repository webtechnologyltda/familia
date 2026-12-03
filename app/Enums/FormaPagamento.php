<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum FormaPagamento: int implements HasColor, HasIcon, HasLabel
{
    case Pix = 1;
    case Dinheiro = 2;

    case Cartao = 3;
    case NaoPago = 4;

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::Dinheiro => 'Dinheiro',
            self::Cartao => 'Cartão',
            self::NaoPago => 'Não Pago',
            default => 'Não Informado'
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pix => 'teal',
            self::Dinheiro => 'success',
            self::Cartao => 'orange',
            self::NaoPago => 'violet',
            default => 'gray'
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pix => 'heroicon-o-qr-code',
            self::Dinheiro => 'heroicon-o-banknotes',
            self::Cartao => 'heroicon-o-credit-card',
            self::NaoPago => 'heroicon-o-document-text'
        };
    }
}
