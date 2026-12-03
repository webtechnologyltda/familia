<?php

namespace App\Support\Reports;

use App\Models\Campista;
use App\Models\User;

enum FamilyReportType: string
{
    case Pending = 'pendencias';
    case Quality = 'qualidade';
    case Composition = 'composicao';
    case Accountability = 'prestacao-contas';
    case Families = 'fichas';
    case Tribes = 'tribos';
    case Shirts = 'camisetas';
    case Contacts = 'contatos';
    case Payments = 'pagamentos';
    case Health = 'enfermagem';
    case Capacity = 'ocupacao';
    case Debts = 'inadimplencia';
    case Closure = 'fechamento';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendências operacionais',
            self::Quality => 'Qualidade cadastral',
            self::Composition => 'Composição das tribos',
            self::Accountability => 'Prestação de contas',
            self::Families => 'Fichas por família',
            self::Tribes => 'Quadrante por tribo',
            self::Shirts => 'Materiais e camisetas',
            self::Contacts => 'Contatos',
            self::Payments => 'Pagamentos e presença',
            self::Health => 'Enfermagem',
            self::Capacity => 'Capacidade e ocupação',
            self::Debts => 'Inscrições pendentes de pagamento',
            self::Closure => 'Fechamento financeiro',
        };
    }

    public function acceptsFamilyFilters(): bool
    {
        return ! in_array($this, [self::Accountability, self::Closure], true);
    }

    public function permission(): string
    {
        return 'report_'.$this->value;
    }

    public function canBeAccessedBy(User $user): bool
    {
        return ($user->can('export', Campista::class) || $user->can($this->permission()))
            && ($this !== self::Health || $user->can('report_health'))
            && (! in_array($this, [self::Closure, self::Payments, self::Debts, self::Accountability], true) || $user->can('view_any_lancamento'));
    }
}
