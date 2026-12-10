<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum LiberacaoInscricoesEquipeTrabalhoStatusEnum: int implements HasColor, HasIcon, HasLabel
{
    case LIBERADO = 0;
    case TRANCADO = 1;
    case ENCERRADO = 2;

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::LIBERADO => 'success',
            self::TRANCADO => 'warning',
            self::ENCERRADO => 'info',
            default => 'gray'
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::LIBERADO => 'heroicon-o-lock-open',
            self::TRANCADO => 'heroicon-o-lock-closed',
            self::ENCERRADO => 'heroicon-o-archive-box',
        };
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::LIBERADO => 'Liberado',
            self::TRANCADO => 'Trancado',
            self::ENCERRADO => 'Encerrado',
        };
    }
}
