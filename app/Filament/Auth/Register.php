<?php

namespace App\Filament\Auth;

use App\Support\Auth\InitialAdminSetup;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

class Register extends BaseRegister
{
    #[Unexposed]
    public function mount(): void
    {
        abort_unless(InitialAdminSetup::isAvailable(), 404);

        parent::mount();
    }

    protected function beforeValidate(): void
    {
        abort_unless(InitialAdminSetup::isAvailable(), 404);
    }

    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        return InitialAdminSetup::create($data);
    }

    #[Unexposed]
    public function getHeading(): string
    {
        return 'Cadastre o primeiro administrador';
    }

    #[Unexposed]
    public function getSubheading(): ?string
    {
        return null;
    }
}
