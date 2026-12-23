<?php

namespace App\Support\EquipeTrabalho;

use App\Enums\LiberacaoInscricoesEquipeTrabalhoStatusEnum;
use App\Enums\StatusInscricaoEquipeTrabalho;
use App\Models\EquipeTrabalho;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Common\Exception\OpenSpoutException;

final readonly class TeamResponseImport
{
    public function __construct(private TeamResponses $reader) {}

    public function run(string $path, bool $simulate): TeamImportResult
    {
        try {
            $responses = $this->reader->read($path);
        } catch (OpenSpoutException|\TypeError|\ValueError|\ErrorException $error) {
            throw new InvalidArgumentException('Não foi possível ler a planilha. Confira se o arquivo é um XLSX válido.', previous: $error);
        }

        $new = DB::transaction(function () use ($responses, $simulate): int {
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

            if ($conflicts) {
                throw new InvalidArgumentException('Contatos já cadastrados com outra identificação nas linhas '.implode(', ', $conflicts).'. Nada foi alterado.');
            }
            if ($simulate || ! $pending) {
                return count($pending);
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

            return count($pending);
        });

        return TeamImportResult::fromResponses($responses, $new);
    }

    private function contacts(array $data): array
    {
        return array_filter([
            Str::lower(trim($data['email'] ?? '')),
            preg_replace('/\D/', '', $data['telefone_contato'] ?? ''),
        ]);
    }
}
