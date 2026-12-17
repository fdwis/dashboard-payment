<?php

namespace App\Console\Commands;

use App\Models\EmailChangeRequest;
use App\Models\LoginAttempt;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dashboard:prune-auth-data')]
#[Description('Hapus data auth Dashboard kedaluwarsa dan terapkan retensi audit keamanan')]
class PruneAuthDataCommand extends Command
{
    public function handle(): int
    {
        $graceHours = max(24, (int) config('dashboard.retention.expired_auth_grace_hours', 24));
        $loginAttemptsDays = max(1, (int) config('dashboard.retention.login_attempts_days', 90));
        $securityEventsDays = max(1, (int) config('dashboard.retention.security_events_days', 180));
        $now = now();

        $expiredChallenges = MfaChallenge::query()
            ->where('expires_at', '<=', $now->copy()->subHours($graceHours))
            ->delete();

        $expiredEmailChanges = EmailChangeRequest::query()
            ->where('expires_at', '<=', $now->copy()->subHours($graceHours))
            ->delete();

        $oldLoginAttempts = LoginAttempt::query()
            ->where('created_at', '<', $now->copy()->subDays($loginAttemptsDays))
            ->delete();

        $oldSecurityEvents = SecurityEvent::query()
            ->where('created_at', '<', $now->copy()->subDays($securityEventsDays))
            ->delete();

        $this->info(sprintf(
            'Pruned auth data: mfa_challenges=%d, email_change_requests=%d, login_attempts=%d, security_events=%d',
            $expiredChallenges,
            $expiredEmailChanges,
            $oldLoginAttempts,
            $oldSecurityEvents,
        ));

        return self::SUCCESS;
    }
}
