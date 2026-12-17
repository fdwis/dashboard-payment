<?php

namespace App\Services\Auth;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LoginAttemptService
{
    public function record(
        string $email,
        ?User $user,
        bool $successful,
        ?string $failureReason = null,
        ?Request $request = null,
    ): LoginAttempt {
        $request ??= request();

        return LoginAttempt::create([
            'email' => Str::limit(trim($email), 255, ''),
            'user_id' => $user?->id,
            'ip_address' => $request?->ip(),
            'user_agent' => $this->truncate($request?->userAgent()),
            'successful' => $successful,
            'failure_reason' => $successful ? null : $failureReason,
            'created_at' => now(),
        ]);
    }

    private function truncate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Str::limit($value, 1000, '');
    }
}
