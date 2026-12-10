<?php

namespace App\Models;

use App\Support\Auditing\AuditPresenter;
use App\Support\Auditing\SafeUrlResolver;
use App\Support\Security\SensitiveDataRedactor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use OwenIt\Auditing\Models\Audit as BaseAudit;
use STS\FilamentImpersonate\Facades\Impersonation;

class Audit extends BaseAudit
{
    public static function recordEvent(Model $subject, string $event, array $before = [], array $after = [], ?User $actor = null, ?User $impersonator = null): void
    {
        if (! config('audit.enabled')) {
            return;
        }
        $actor ??= auth()->user();
        $redactor = app(SensitiveDataRedactor::class);
        static::create([
            'record_label' => AuditPresenter::subjectName($subject),
            'event' => $event, 'auditable_type' => $subject->getMorphClass(), 'auditable_id' => $subject->getKey(),
            'user_type' => $actor?->getMorphClass(), 'user_id' => $actor?->getKey(),
            'impersonate_id' => $impersonator?->getKey() ?? Impersonation::getImpersonatorId(),
            'old_values' => $redactor->redact($before), 'new_values' => $redactor->redact($after),
            'ip_address' => request()->ip(), 'user_agent' => mb_substr((string) request()->userAgent(), 0, 1023),
            'url' => SafeUrlResolver::current(),
        ]);
    }

    /** @return MorphTo<Model, $this> */
    #[\Override]
    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonate_id');
    }
}
