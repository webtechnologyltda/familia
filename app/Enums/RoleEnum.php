<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RoleEnum: int implements HasColor, HasLabel
{
    case SuperAdministrador = 1;
    case UsuarioComum = 2;
    case Financeiro = 3;
    case Administrador = 4;
    case Enfermaria = 5;




    public static function getRoleEnum($role)
    {
        return self::tryFrom((int) $role) ?? self::UsuarioComum;
    }

    public static function getRoleEnumDescriptionById($role)
    {
        return self::getRoleEnum($role)->getLabel();
    }

    public static function getRoleEnumDescription($role)
    {
        return $role->getLabel();
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::SuperAdministrador => 'danger',
            self::Financeiro => 'warning',
            self::Administrador => 'orange',
            self::Enfermaria => 'teal',
            default => 'info'
        };
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::SuperAdministrador => 'Super Administrador',
            self::Financeiro => 'Financeiro',
            self::Administrador => 'Administrador',
            self::Enfermaria => 'Enfermaria',
            default => 'Usuário Comum'
        };
    }
}
