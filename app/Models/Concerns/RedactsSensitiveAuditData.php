<?php

namespace App\Models\Concerns;

use App\Support\Security\SensitiveDataRedactor;
use STS\FilamentImpersonate\Facades\Impersonation;

trait RedactsSensitiveAuditData
{
    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function transformAudit(array $data): array
    {
        $data['record_label'] = \App\Support\Auditing\AuditPresenter::subjectName($this);
        $data['impersonate_id'] = Impersonation::getImpersonatorId();
        $redactor = app(SensitiveDataRedactor::class);
        $data['old_values'] = $redactor->redact($data['old_values'] ?? []);
        $data['new_values'] = $redactor->redact($data['new_values'] ?? []);

        return $data;
    }
}
