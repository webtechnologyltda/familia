<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.equipe_trabalho_habilitada', true);
    }

    public function down(): void
    {
        $this->migrator->delete('general.equipe_trabalho_habilitada');
    }
};
