<?php

namespace App\Console\Commands;

use App\Support\EquipeTrabalho\TeamResponseImport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('equipe:importar {arquivo : Caminho local do XLSX de respostas da equipe de 2027} {--simular : Valida sem alterar dados ou configurações}')]
#[Description('Importa a equipe como pendente sem cobranças, habilita o painel e encerra as inscrições públicas da equipe')]
class ImportTeamResponses extends Command
{
    public function handle(TeamResponseImport $import): int
    {
        $path = realpath($this->argument('arquivo'));
        if (! $path || ! is_file($path) || ! is_readable($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xlsx') {
            $this->error('Informe o caminho de um arquivo .xlsx legível.');

            return self::FAILURE;
        }

        $simulate = (bool) $this->option('simular');
        try {
            $result = $import->run($path, $simulate);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line($result->summary);
        foreach ($result->warnings as $warning) {
            $this->warn($warning);
        }
        $this->info(($simulate ? 'Simulação: ' : '').$result->message($simulate));

        return self::SUCCESS;
    }
}
