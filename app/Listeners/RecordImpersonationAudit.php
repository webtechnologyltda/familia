<?php

namespace App\Listeners;

use App\Models\Audit;
use App\Models\User;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class RecordImpersonationAudit
{
    public function handle(EnterImpersonation|LeaveImpersonation $event): void
    {
        if (! $event->impersonated instanceof User || ! $event->impersonator instanceof User) {
            return;
        }

        Audit::recordEvent(
            $event->impersonated,
            $event instanceof EnterImpersonation ? 'impersonation_started' : 'impersonation_ended',
            actor: $event->impersonated,
            impersonator: $event->impersonator,
        );
    }
}
