<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.valor_acampamento_infantil', 10000);
    }

    public function down(): void
    {
        $this->migrator->delete('general.valor_acampamento_infantil');
    }
};
