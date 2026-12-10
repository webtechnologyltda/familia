<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RoleEnum;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

use OwenIt\Auditing\Contracts\Auditable;

class User extends Authenticatable implements FilamentUser, HasAvatar, Auditable
{
    use Concerns\RedactsSensitiveAuditData, \OwenIt\Auditing\Auditable {
        Concerns\RedactsSensitiveAuditData::transformAudit insteadof \OwenIt\Auditing\Auditable;
    }

    use HasFactory;
    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'avatar_url',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'registration_export_columns' => 'array',
        ];
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return filled($this->avatar_url) ? '/storage/'.$this->avatar_url : null;
    }

    protected static function booted(): void
    {
        static::updated(function (self $user): void {
            $previous = $user->getOriginal('avatar_url');
            if ($user->wasChanged('avatar_url') && filled($previous) && dirname($previous) === 'avatars/'.$user->getKey()) {
                $user->getConnection()->afterCommit(fn () => Storage::disk('public')->delete($previous));
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->relationLoaded('roles') ? $this->roles->isNotEmpty() : $this->roles()->exists();
    }

    public function canImpersonate(): bool
    {
        return $this->isSuperAdmin();
    }

    public function canBeImpersonated(): bool
    {
        return ! $this->isSuperAdmin() && $this->canAccessPanel(Filament::getPanel('admin'));
    }

    public function hasPermission(Permission $permission)
    {
        return $this->hasAnyRoles($permission->roles());
    }

    public function hasAnyRoles($roles)
    {

        if (is_array($roles) || is_object($roles)) {

            foreach ($roles as $role) {
                if ($this->roles->contains('name', $role->name)) {
                    return $this->roles->contains('name', $role->name);
                }
            }
        }

        return $this->roles->contains('name', $roles);

    }

    public function isSuperAdmin()
    {
        return $this->hasRole(RoleEnum::SuperAdministrador->getLabel());
    }

    public function canManagePayments(): bool
    {
        return $this->hasRole([RoleEnum::Financeiro->getLabel(), RoleEnum::SuperAdministrador->getLabel()], 'web');
    }

    public function canExportRegistrations(): bool
    {
        return $this->hasRole([RoleEnum::Administrador->getLabel(), RoleEnum::SuperAdministrador->getLabel()], 'web');
    }
}
