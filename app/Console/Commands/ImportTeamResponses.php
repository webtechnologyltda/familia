<?php

namespace App\Console\Commands;

use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Models\EquipeTrabalho;
use App\Settings\GeneralSettings;
use App\Support\EquipeTrabalho\TeamResponses;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Common\Exception\OpenSpoutException;

#[Signature('equipe:importar {arquivo : Caminho local do XLSX de respostas da equipe de 2027} {--simular : Valida sem alterar dados ou configurações}')]
#[Description('Importa a equipe como pendente sem cobranças, habilita o painel e encerra as inscrições públicas da equipe')]
class ImportTeamResponses extends Command
{
    public function handle(TeamResponses $reader): int
    {
        $path = realpath($this->argument('arquivo'));
        if (! $path || ! is_file($path) || ! is_readable($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xlsx') {
            $this->error('Informe o caminho de um arquivo .xlsx legível.');

            return self::FAILURE;
        }

        try {
            $responses = $reader->read($path);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (OpenSpoutException) {
            $this->error('Não foi possível ler a planilha XLSX.');

            return self::FAILURE;
        }

        $this->summary($responses);
        $simulate = $this->option('simular');
        [$created, $conflicts] = DB::transaction(function () use ($responses, $simulate) {
            DB::table('settings')->where('group', 'general')->where('name', 'qtd_max_vagas')->lockForUpdate()->firstOrFail();
            $keys = $contacts = $pending = $conflicts = [];
            foreach (EquipeTrabalho::query()->get(['submission_key', 'form_data']) as $registration) {
                $keys[$registration->submission_key] = true;
                foreach ($this->contacts($registration->form_data ?? []) as $contact) {
                    $contacts[$contact] = true;
                }
            }

            foreach ($responses as $line => $response) {
                $key = $response['submission_key'];
                if (isset($keys[$key])) {
                    continue;
                }

                $identifiers = $this->contacts($response['form_data']);
                if (array_intersect_key(array_flip($identifiers), $contacts)) {
                    $conflicts[] = $line;

                    continue;
                }

                $pending[] = $response;
                $keys[$key] = true;
                foreach ($identifiers as $contact) {
                    $contacts[$contact] = true;
                }
            }

            if ($simulate || ! $pending || $conflicts) {
                return [count($pending), $conflicts];
            }

            $settings = app(GeneralSettings::class);
            $settings->equipe_trabalho_habilitada = true;
            $settings->liberacao_inscricoes_equipe_trabalho_status = LiberacaoInscricoesEquipeTrabalhoStatusEnum::ENCERRADO->value;
            $settings->save();

            // External responses must not trigger billing or new-registration notifications.
            foreach ($pending as $response) {
                $registration = new EquipeTrabalho;
                $registration->submission_key = $response['submission_key'];
                $registration->nome = $response['nome'];
                $registration->form_data = $response['form_data'];
                $registration->status = StatusInscricaoEquipeTrabalho::Pendente;
                $registration->saveOrFail();
            }

            return [count($pending), []];
        });

        if ($conflicts) {
            $this->error('Contatos já cadastrados com outra identificação nas linhas '.implode(', ', $conflicts).'. Nada foi alterado.');

            return self::FAILURE;
        }
        if ($created === 0) {
            $this->info('A carga já foi feita. Nenhuma inscrição duplicada ou alterada.');

            return self::SUCCESS;
        }

        $existing = count($responses) - $created;
        $this->info($simulate
            ? "Simulação: {$created} novas inscrições, {$existing} já cadastradas. Nenhuma alteração."
            : "Carga concluída: {$created} inscrições pendentes sem cobranças, {$existing} já cadastradas. Painel habilitado e inscrições públicas da equipe encerradas.");

        return self::SUCCESS;
    }

    private function contacts(array $data): array
    {
        return array_filter([
            Str::lower(trim($data['email'] ?? '')),
            preg_replace('/\D/', '', $data['telefone_contato'] ?? ''),
        ]);
    }

    private function summary(array $responses): void
    {
        $forms = collect($responses)->pluck('form_data');
        $members = $forms->pluck('familiares')->collapse();
        $this->line(sprintf('%d famílias, %d integrantes, %d datas de nascimento e %d links de fotos.',
            $forms->count(), $members->count(), $members->whereNotNull('data_nascimento')->count(), $forms->whereNotNull('foto_drive')->count()));

        $warnings = [];
        foreach ($responses as $line => $response) {
            $form = $response['form_data'];
            if (! $form['familiares']) {
                $warnings['Sem nomes individuais'][] = $line;
            }
            if (collect($form['familiares'])->contains(fn ($member) => ! $member['data_nascimento'])) {
                $warnings['Data de nascimento ausente'][] = $line;
            }
            if (strlen($form['telefone_contato'] ?? '') < 10) {
                $warnings['Telefone ausente ou sem DDD'][] = $line;
            }
            if (! $form['email']) {
                $warnings['E-mail ausente'][] = $line;
            }
        }
        foreach ($warnings as $message => $lines) {
            $this->warn($message.' (linhas '.implode(', ', $lines).').');
        }
    }
}
