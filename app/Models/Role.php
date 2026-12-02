<?php

namespace App\Models;

use App\Enums\RoleEnum;
use App\Models\Concerns\RedactsSensitiveAuditData;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole implements Auditable
{
    use \OwenIt\Auditing\Auditable, RedactsSensitiveAuditData {
        RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }

    public function isSystem(): bool
    {
        return in_array($this->name, collect(RoleEnum::cases())
            ->map(fn (RoleEnum $role): string => RoleEnum::getRoleEnumDescription($role))
            ->all(), true);
    }

    public function isSuperAdministrator(): bool
    {
        return $this->name === RoleEnum::getRoleEnumDescription(RoleEnum::SuperAdministrador);
    }
}
