<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RootRegistrationRedirectEnum: string implements HasLabel
{
    case Campistas = 'campistas';
    case EquipeTrabalho = 'equipe_trabalho';

    /**
     * @return array<string, string>
     */
    public static function configurationOptions(): array
    {
        return [
            self::Campistas->value => 'Inscrições das famílias',
            self::EquipeTrabalho->value => 'Inscrições da equipe de trabalho',
        ];
    }

    public static function defaultValue(): string
    {
        return self::Campistas->value;
    }

    public static function normalize(mixed $value): string
    {
        $redirect = self::tryFrom((string) $value);

        return $redirect instanceof self ? $redirect->value : self::defaultValue();
    }

    public function routeName(): string
    {
        return match ($this) {
            self::Campistas => 'campista',
            self::EquipeTrabalho => 'inscricao-equipe-trabalho',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Campistas => 'Famílias',
            self::EquipeTrabalho => 'Equipe de trabalho',
        };
    }
}
