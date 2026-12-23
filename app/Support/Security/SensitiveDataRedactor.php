<?php

namespace App\Support\Security;

final class SensitiveDataRedactor
{
    private const string REDACTED = '[REDACTED]';

    /** @var list<string> */
    private const array SENSITIVE_KEY_PARTS = [
        'authorization', 'cookie', 'password', 'passwd', 'secret', 'token',
        'invitation_key', 'submission_key', 'codigo_acesso', 'pix_copia_cola', 'dados_bancarios', 'two_factor', 'passkey', 'comprovante', 'remedio', 'medicamento',
        'recomendacao', 'alerg', 'doenca', 'saude', 'necessidade_especial',
        'observacao_integrante', 'foto_drive',
    ];

    public function redact(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && $this->isSensitiveKey($key)) {
            return self::REDACTED;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return $this->redact($decoded);
            }

            return preg_replace(
                '/(authorization|password|passwd|secret|token|cookie)([\s"\'=:]+)([^\s,;"\'}]+)/iu',
                '$1$2'.self::REDACTED,
                $value,
            ) ?? $value;
        }

        if (! is_array($value)) {
            return $value;
        }

        $redacted = [];

        foreach ($value as $itemKey => $itemValue) {
            $redacted[$itemKey] = $this->redact($itemValue, is_string($itemKey) ? $itemKey : null);
        }

        return $redacted;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = str($key)->lower()->ascii()->toString();

        return collect(self::SENSITIVE_KEY_PARTS)
            ->contains(fn (string $part): bool => str_contains($normalized, $part));
    }
}
