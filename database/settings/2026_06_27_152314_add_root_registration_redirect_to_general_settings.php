<?php

use App\Enums\RootRegistrationRedirectEnum;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if ($this->migrator->exists('general.redirecionamento_pagina_inicial_inscricoes')) {
            return;
        }

        $this->migrator->inGroup('general', function (SettingsBlueprint $blueprint): void {
            $blueprint->add(
                'redirecionamento_pagina_inicial_inscricoes',
                RootRegistrationRedirectEnum::defaultValue(),
            );
        });
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('general.redirecionamento_pagina_inicial_inscricoes');
    }
};
