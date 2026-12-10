<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CardReceiptStatus: string implements HasColor, HasIcon, HasLabel
{
    case AwaitingPayment = 'awaiting_payment';
    case Expected = 'expected';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function getIcon(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'heroicon-o-clock',
            self::Expected => 'heroicon-o-calendar-days',
            self::Received => 'heroicon-o-check-circle',
            self::Cancelled => 'heroicon-o-x-circle',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Aguardando pagamento',
            self::Expected => 'A receber',
            self::Received => 'Recebido',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'gray',
            self::Expected => 'warning',
            self::Received => 'success',
            self::Cancelled => 'danger',
        };
    }
}
