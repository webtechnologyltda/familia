<?php

namespace App\Support;

use App\Settings\GeneralSettings;

class CampPublicUrls
{
    public static function forRoute(string $name): string
    {
        return rtrim(config('app.url'), '/').route($name, absolute: false);
    }

    public static function registration(RegistrationAccessGuard $guard, GeneralSettings $settings): ?string
    {
        if ($guard->requiresAccessCode(RegistrationAccessGuard::AUDIENCE_CAMPISTAS, $settings)) {
            return null;
        }

        return self::forRoute($guard->rootRedirectRouteName($settings) === 'campista' ? 'welcome' : 'campista');
    }
}
