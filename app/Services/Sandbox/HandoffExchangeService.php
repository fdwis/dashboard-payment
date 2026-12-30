<?php

namespace App\Services\Sandbox;

use App\Models\SandboxHandoffCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HandoffExchangeService
{
    public function consume(string $code): ?User
    {
        if ($code === '') {
            return null;
        }

        $codeHash = hash('sha256', $code);

        return DB::transaction(function () use ($codeHash): ?User {
            $handoff = SandboxHandoffCode::query()
                ->where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if (! $handoff instanceof SandboxHandoffCode) {
                return null;
            }

            if ($handoff->consumed_at !== null
                || $handoff->expires_at === null
                || ! $handoff->expires_at->isFuture()) {
                return null;
            }

            $user = $handoff->sandboxUser()->first();

            if (! $user instanceof User
                || ! $user->isActive()
                || ! $user->hasValidRoleConfiguration()) {
                return null;
            }

            $now = now();
            $consumed = SandboxHandoffCode::query()
                ->whereKey($handoff->getKey())
                ->whereNull('consumed_at')
                ->where('expires_at', '>', $now)
                ->update([
                    'consumed_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($consumed !== 1) {
                return null;
            }

            return $user;
        });
    }
}
