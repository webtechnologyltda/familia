<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.idade_maxima_valor_infantil', 10);
    }

    public function down(): void
    {
        $this->migrator->delete('general.idade_maxima_valor_infantil');
    }
};
