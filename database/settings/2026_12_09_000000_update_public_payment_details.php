<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update(
            'general.pix_copia_cola',
            fn () => '00020126580014br.gov.bcb.pix0136920b0122-4c4e-4a3b-b5e5-f71c446ceade5204000053039865802BR5919DIOCESE_DE_BLUMENAU6010Navegantes610988370-57362180514Acampdefamilia63042A32',
        );

        $this->migrator->update('general.dados_bancarios', function (?string $details): string {
            $details = preg_replace('/^\h*Conta\h*:[^\r\n]*\R?/mi', '', $details ?? '');

            return trim(trim($details)."\nConta: 163628-6");
        });
    }

    public function down(): void
    {
        // Keep the current payment destination when rolling back application code.
    }
};
