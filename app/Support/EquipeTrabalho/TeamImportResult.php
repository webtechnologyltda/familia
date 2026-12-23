<?php

namespace App\Support\EquipeTrabalho;

final readonly class TeamImportResult
{
    private function __construct(
        public int $new,
        public int $existing,
        public string $summary,
        public array $warnings,
    ) {}

    public static function fromResponses(array $responses, int $new): self
    {
        $forms = collect($responses)->pluck('form_data');
        $members = $forms->pluck('familiares')->collapse();
        $summary = sprintf('%s, %s, %s e %s.',
            trans_choice('{1} 1 família|[0,*] :count famílias', $forms->count()),
            trans_choice('{1} 1 integrante|[0,*] :count integrantes', $members->count()),
            trans_choice('{1} 1 data de nascimento|[0,*] :count datas de nascimento', $members->whereNotNull('data_nascimento')->count()),
            trans_choice('{1} 1 link de foto|[0,*] :count links de fotos', $forms->whereNotNull('foto_drive')->count()),
        );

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

        $messages = [];
        foreach ($warnings as $message => $lines) {
            $messages[] = $message.' (linhas '.implode(', ', $lines).').';
        }

        return new self($new, count($responses) - $new, $summary, $messages);
    }

    public function message(bool $simulate): string
    {
        if (! $this->new) {
            return 'A carga já foi feita. Nenhuma inscrição duplicada ou alterada.';
        }

        return $simulate
            ? "Novas inscrições a importar: {$this->new}. Já cadastradas: {$this->existing}."
            : "Carga concluída. Inscrições pendentes sem cobranças: {$this->new}. Já cadastradas: {$this->existing}. Painel habilitado e inscrições públicas da equipe encerradas.";
    }
}
