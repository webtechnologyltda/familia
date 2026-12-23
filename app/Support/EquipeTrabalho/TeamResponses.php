<?php

namespace App\Support\EquipeTrabalho;

use DateTimeInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Reader\XLSX\Reader;
use Ramsey\Uuid\Uuid;

final class TeamResponses
{
    private const HEADERS = [
        'Carimbo de data/hora', 'A sua família pode participar das formações',
        'A sua família pode participar da vivência', 'Nome, sobrenome e data de nascimento',
        'Telefone representante', 'Qual edição', 'Em quais Acampamentos',
        'Quais funções', 'Quais as 03 funções', 'Adicione uma foto',
        'Qual momento ou desafio', 'Endereço de e-mail',
    ];

    public function read(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $responses = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = $row->toArray();
                    if ($line === 1) {
                        foreach (self::HEADERS as $index => $question) {
                            if (! str_starts_with(trim($cells[$index] ?? ''), $question)) {
                                throw new InvalidArgumentException('Cabeçalho inesperado na coluna '.chr(65 + $index).'.');
                            }
                        }

                        continue;
                    }

                    if ($row->isEmpty()) {
                        continue;
                    }

                    try {
                        $responses[$line] = $this->parse(array_pad($cells, 12, null));
                    } catch (InvalidArgumentException $error) {
                        throw new InvalidArgumentException("Linha {$line}: ".$error->getMessage());
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        if (! $responses) {
            throw new InvalidArgumentException('A planilha não contém respostas.');
        }

        return $responses;
    }

    private function parse(array $cells): array
    {
        [$time, $training, $experience, $names, $contact, $attended, $served, $roles, $choices, $photo, $story, $email] = $cells;
        if (! $time instanceof DateTimeInterface || blank($names)) {
            throw new InvalidArgumentException('Confira o carimbo de data/hora e os integrantes.');
        }

        $submitted = $time->format('Y-m-d H:i:s');
        $phones = [];
        foreach ($this->values((string) $contact) as $value) {
            $digits = preg_replace('/\D/', '', $value);
            if ($digits !== '') {
                $phones[] = $digits;
            }
        }
        if (count($phones) > 3 || array_filter($phones, fn ($phone) => ! preg_match('/^\d{8,15}$/', $phone))) {
            throw new InvalidArgumentException('Confira os números de telefone.');
        }

        [$surname, $members] = $this->family(trim($names), (int) $time->format('Y'));
        $email = trim($email ?? '');
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('E-mail inválido.');
        }

        if ($photo && ! preg_match('~^https://drive\.google\.com/(?:open\?id=|file/d/)[\w-]+(?:/view.*)?$~D', trim($photo))) {
            throw new InvalidArgumentException('Confira o link da foto no Google Drive.');
        }

        foreach ([$training, $experience] as $answer) {
            if (! in_array(trim($answer ?? ''), ['Sim', 'Não'], true)) {
                throw new InvalidArgumentException('Confira as respostas sobre disponibilidade.');
            }
        }

        return [
            'nome' => $surname,
            'submission_key' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'equipe-2027:'.$submitted.':'.Str::lower($email ?: ($phones[0] ?? $surname)))->toString(),
            'form_data' => [
                'respondido_em' => $submitted,
                'formacoes' => trim($training),
                'vivencia' => trim($experience),
                'familiares' => $members,
                'telefone_contato' => $phones[0] ?? null,
                'telefone_contato1' => $phones[1] ?? null,
                'telefone_contato2' => $phones[2] ?? null,
                'email' => $email ?: null,
                'edicoes_participou' => $this->values($attended),
                'edicoes_serviu' => $this->values($served),
                'funcoes_anteriores' => $this->values($roles),
                'funcoes_desejadas' => $this->values($choices),
                'foto_drive' => trim($photo ?? '') ?: null,
                'momento_marcante' => trim($story ?? ''),
            ],
        ];
    }

    private function values(?string $value): array
    {
        return preg_split('/\s*(?:,|\R)\s*/u', trim($value ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    }

    private function family(string $text, int $year): array
    {
        $surname = null;
        if (preg_match('/(?:^|\R)fam[ií]lia\s+([^\r\n\d]+)$/iu', $text, $match)) {
            $surname = trim($match[1]);
            $text = trim(Str::beforeLast($text, $match[0]));
        }

        // Some responses list both names first, then both dates in the same order.
        if (preg_match('~^([^\d\r\n]+?) e ([^\d\r\n]+)\R(\d+/\d+/\d+) e (\d+/\d+/\d+)$~u', $text, $pair)) {
            $text = "$pair[1] $pair[3], $pair[2] $pair[4]";
        }

        $text = preg_replace('~(?<!\d )\b(\d{2}) (\d{2})(\d{2})\b~', '$1/$2/$3', $text);
        $text = preg_replace('/\s*-\s*Nasc\.?:\s*/iu', ' ', $text);
        $date = '\d{1,2}\s*[./ ]\s*\d{1,2}\s*[./ ]\s*(?:\d{4}|\d{2})(?!\d)';
        $text = preg_replace("~($date)\)?[.]?\s*(?:e\s+)?(?=\p{L})~u", "$1\n", $text);
        $members = [];
        $surnames = [];
        foreach (preg_split('/\s*(?:,|\R|\s+-\s+(?!\d)|\s+e\s+)\s*/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $part = trim($part, " \t.-");
            if ($part === '' || $part === 'e') {
                continue;
            }
            $member = ['data_nascimento' => null];
            if (preg_match("~\(?($date)\)?\.?\s*(?:\(([^)]+)\))?$~u", $part, $match)) {
                $part = Str::beforeLast($part, $match[0]);
                [$day, $month, $birthYear] = array_map('intval', preg_split('/[.\/\s]+/', $match[1]));
                if ($birthYear < 100) {
                    $birthYear += $birthYear > $year % 100 ? 1900 : 2000;
                }
                if (! checkdate($month, $day, $birthYear) || $birthYear > $year) {
                    throw new InvalidArgumentException('Data de nascimento inválida.');
                }
                $member['data_nascimento'] = sprintf('%04d-%02d-%02d', $birthYear, $month, $day);
                if (isset($match[2])) {
                    $member['observacao_integrante'] = trim($match[2]);
                }
            } elseif (preg_match('/\s+(\d{1,3})(?: anos)?$/iu', $part, $age)) {
                $part = Str::beforeLast($part, $age[0]);
                $member['idade_informada'] = (int) $age[1];
            }

            $name = Str::squish(trim($part, " \t.-"));
            if (! $name || preg_match('/[\d()\/:]/', $name)) {
                throw new InvalidArgumentException('Confira a separação entre nomes e datas.');
            }
            $members[] = ['nome' => $name] + $member;
            if (str_contains($name, ' ')) {
                $last = Str::afterLast($name, ' ');
                $surnames[] = Str::title($last);
            }
        }

        $frequencies = array_count_values($surnames);
        arsort($frequencies);

        $surname ??= array_key_first($frequencies) ?? $members[0]['nome'] ?? null;
        if (blank($surname) || mb_strlen($surname) > 255) {
            throw new InvalidArgumentException('Confira o sobrenome da família.');
        }

        return [$surname, $members];
    }
}
