<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('general', function (SettingsBlueprint $blueprint): void {
            $blueprint->add('cartao_maximo_parcelas', 12);
            $blueprint->add('cartao_regra_recebimento', 'installment_schedule');
            $blueprint->add('cartao_primeiro_repasse_dias', 30);
            $blueprint->add('cartao_intervalo_repasses_dias', 30);
            $blueprint->add('cartao_contagem_dias', 'calendar_days');
            $blueprint->add('cartao_modo_conciliacao', 'manual');
        });
    }

    public function down(): void
    {
        $this->migrator->inGroup('general', function (SettingsBlueprint $blueprint): void {
            foreach (['cartao_maximo_parcelas', 'cartao_regra_recebimento', 'cartao_primeiro_repasse_dias', 'cartao_intervalo_repasses_dias', 'cartao_contagem_dias', 'cartao_modo_conciliacao'] as $setting) {
                $blueprint->delete($setting);
            }
        });
    }
};
