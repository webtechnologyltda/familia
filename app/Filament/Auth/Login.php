<?php

namespace App\Filament\Auth;

use App\Support\Auth\InitialAdminSetup;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Components\Attributes\Unexposed;

class Login extends BaseLogin
{
    protected array $extraBodyAttributes = ['class' => 'camp-admin-login'];

    #[Unexposed]
    public function mount(): void
    {
        if (InitialAdminSetup::isAvailable()) {
            $this->redirectRoute('filament.admin.auth.register');

            return;
        }

        parent::mount();
    }

    #[Unexposed]
    public function getSubheading(): ?string
    {
        return null;
    }
}
