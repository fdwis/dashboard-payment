<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ACCOUNT_TYPE_INTERNAL = 'internal';

    public const ACCOUNT_TYPE_EXTERNAL = 'external';

    public const ROLE_SUPER_ADMIN = 'super-admin';

    public const ROLE_ADMIN = 'admin';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const ORGANIZATION_ROLE_OWNER = 'owner';

    public const ORGANIZATION_ROLE_ADMIN = 'admin';

    public const ORGANIZATION_ROLE_MEMBER = 'member';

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
            'organization_id' => 'integer',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isInternal(): bool
    {
        return $this->account_type === self::ACCOUNT_TYPE_INTERNAL;
    }

    public function isExternal(): bool
    {
        return $this->account_type === self::ACCOUNT_TYPE_EXTERNAL;
    }

    public function isInternalSuperAdmin(): bool
    {
        return $this->isInternal() && $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isInternalAdmin(): bool
    {
        return $this->isInternal() && $this->role === self::ROLE_ADMIN;
    }

    public function hasValidInternalRole(): bool
    {
        return $this->isInternal() && in_array($this->role, [
            self::ROLE_SUPER_ADMIN,
            self::ROLE_ADMIN,
        ], true);
    }

    public function hasValidOrganizationContext(): bool
    {
        return $this->isExternal()
            && is_int($this->organization_id)
            && $this->organization_id > 0
            && in_array($this->organization_role, [
                self::ORGANIZATION_ROLE_OWNER,
                self::ORGANIZATION_ROLE_ADMIN,
                self::ORGANIZATION_ROLE_MEMBER,
            ], true);
    }

    public function isPrivileged(): bool
    {
        if ($this->isInternal()) {
            return $this->isInternalSuperAdmin();
        }

        if ($this->isExternal()) {
            return $this->hasValidOrganizationContext() && in_array($this->organization_role, [
                self::ORGANIZATION_ROLE_OWNER,
                self::ORGANIZATION_ROLE_ADMIN,
            ], true);
        }

        return false;
    }

    public function hasValidRoleConfiguration(): bool
    {
        if ($this->isInternal()) {
            return $this->hasValidInternalRole();
        }

        if ($this->isExternal()) {
            return $this->hasValidOrganizationContext();
        }

        return false;
    }

    public function hasValidAccountConfiguration(): bool
    {
        return $this->isActive()
            && $this->email_verified_at !== null
            && $this->hasValidRoleConfiguration();
    }
}
