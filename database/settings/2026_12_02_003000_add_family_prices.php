<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.valor_acampamento', 20000);
        $this->migrator->add('general.valor_equipe_interna', 8000);
        $this->migrator->add('general.valor_equipe_externa', 8000);
    }

    public function down(): void
    {
        foreach (['valor_acampamento', 'valor_equipe_interna', 'valor_equipe_externa'] as $field) {
            $this->migrator->delete('general.'.$field);
        }
    }
};
