<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.pix_copia_cola', '00020126580014br.gov.bcb.pix01367f1cd711-a519-424b-a03e-d2faf44a379e5204000053039865802BR5919DIOCESE DE BLUMENAU6010NAVEGANTES62290525CDERT4PSJPM9L1ZMHS7PY2DUS63042DB1');
        $this->migrator->add('general.dados_bancarios', "Favorecido: Diocese de Blumenau\nCNPJ: 03.925.280/0035-86\nInstituição: CC da Foz do Rio Itajaí Açu");
        $this->migrator->update('general.telefone_atendente', fn ($phone) => filled($phone) ? $phone : '5547999876256');
    }

    public function down(): void
    {
        $this->migrator->delete('general.pix_copia_cola');
        $this->migrator->delete('general.dados_bancarios');
    }
};
