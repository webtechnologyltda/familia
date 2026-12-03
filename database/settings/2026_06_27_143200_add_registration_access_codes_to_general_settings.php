<?php

use App\Support\RegistrationAccessGuard;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = $this->defaults();

        $this->migrator->inGroup('general', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $name => $value) {
                if ($this->migrator->exists("general.{$name}")) {
                    continue;
                }

                $blueprint->add($name, $value);
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys($this->defaults()) as $name) {
            $this->migrator->deleteIfExists("general.{$name}");
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'exigir_link_acesso_inscricoes_campistas' => false,
            'codigo_acesso_inscricoes_campistas' => RegistrationAccessGuard::generateCampistaCode(),
            'exigir_link_acesso_inscricoes_equipe_trabalho' => false,
            'codigo_acesso_inscricoes_equipe_trabalho' => RegistrationAccessGuard::generateEquipeTrabalhoCode(),
        ];
    }
};
