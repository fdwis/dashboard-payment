<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class RootProtection
{
    /**
     * @return list<int>
     */
    public function rootUserIds(): array
    {
        $configured = config('dashboard.root_user_ids', []);

        if (! is_array($configured) || $configured === []) {
            return [];
        }

        $ids = [];

        foreach ($configured as $candidate) {
            if (is_int($candidate) && $candidate > 0) {
                $ids[] = $candidate;
            } elseif (is_string($candidate) && ctype_digit($candidate) && (int) $candidate > 0) {
                $ids[] = (int) $candidate;
            }
        }

        return array_values(array_unique($ids));
    }

    public function isRoot(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if (! $user->isActive() || ! $user->isInternalSuperAdmin()) {
            return false;
        }

        return in_array((int) $user->id, $this->rootUserIds(), true);
    }

    public function isProtectedRootAccount(User $target): bool
    {
        return $this->isProtectedRootId((int) $target->id);
    }

    public function isProtectedRootId(int $userId): bool
    {
        return in_array($userId, $this->rootUserIds(), true);
    }

    /**
     * @throws AuthorizationException
     */
    public function ensureTargetIsNotRoot(User $target): void
    {
        if ($this->isProtectedRootAccount($target)) {
            throw new AuthorizationException('Akun developer root tidak dapat diubah.');
        }
    }
}
