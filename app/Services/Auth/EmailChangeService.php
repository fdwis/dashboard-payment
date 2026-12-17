<?php

namespace App\Services\Auth;

use App\Mail\EmailChangedNoticeMail;
use App\Mail\VerifyNewEmailMail;
use App\Models\EmailChangeRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EmailChangeService
{
    public function __construct(
        private readonly SecurityEventService $events,
        private readonly SessionSecurityService $sessionSecurity,
    ) {}

    public function requestChange(User $user, string $newEmail, Request $request): EmailChangeRequest
    {
        EmailChangeRequest::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $token = bin2hex(random_bytes(32));
        $ttlMinutes = max(1, (int) config('dashboard.email_change.ttl_minutes', 60));

        $change = EmailChangeRequest::create([
            'user_id' => $user->id,
            'old_email' => $user->email,
            'new_email' => $newEmail,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes($ttlMinutes),
            'consumed_at' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $this->truncate($request->userAgent()),
        ]);

        $verificationUrl = route('account.email.verify', ['token' => $token]);

        Mail::to($newEmail)->queue(new VerifyNewEmailMail(
            recipientName: $user->name,
            newEmail: $newEmail,
            verificationUrl: $verificationUrl,
            expiresMinutes: $ttlMinutes,
        ));

        $this->events->record('auth.email.change_requested', $user, ['channel' => 'email'], $request);

        return $change;
    }

    public function verifyChange(string $token, Request $request): string
    {
        $tokenHash = hash('sha256', $token);

        $change = EmailChangeRequest::query()
            ->where('token_hash', $tokenHash)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $change instanceof EmailChangeRequest) {
            $this->events->record('auth.email.change_failed', null, ['reason' => 'invalid_token'], $request);

            return 'invalid';
        }

        $user = User::query()->find($change->user_id);

        if (! $user instanceof User || ! $user->isActive() || ! $user->hasValidRoleConfiguration()) {
            $this->events->record('auth.email.change_failed', $user, ['reason' => 'invalid_user'], $request);

            return 'invalid';
        }

        $oldEmail = $user->email;
        $newEmail = $change->new_email;

        $updated = DB::transaction(function () use ($user, $change, $oldEmail, $newEmail): bool {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->first();
            $lockedChange = EmailChangeRequest::query()->whereKey($change->id)->lockForUpdate()->first();

            if (! $lockedUser instanceof User || ! $lockedChange instanceof EmailChangeRequest) {
                return false;
            }

            if ($lockedChange->consumed_at !== null || $lockedChange->expires_at->isPast()) {
                return false;
            }

            $emailTaken = User::query()
                ->where('email', $newEmail)
                ->whereKeyNot($lockedUser->id)
                ->exists();

            if ($emailTaken) {
                return false;
            }

            $lockedUser->forceFill([
                'email' => $newEmail,
                'email_verified_at' => now(),
            ])->save();

            $lockedChange->forceFill(['consumed_at' => now()])->save();

            EmailChangeRequest::query()
                ->where('user_id', $lockedUser->id)
                ->whereKeyNot($lockedChange->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            DB::table('password_reset_tokens')
                ->whereIn('email', [$oldEmail, $newEmail])
                ->delete();

            $this->sessionSecurity->invalidateAllSessions($lockedUser);
            $this->sessionSecurity->clearRememberToken($lockedUser);

            return true;
        });

        if (! $updated) {
            $this->events->record('auth.email.change_failed', $user, ['reason' => 'verification_failed'], $request);

            return 'invalid';
        }

        $this->events->record('auth.email.changed', $user, ['channel' => 'email'], $request);

        try {
            Mail::to($oldEmail)->queue(new EmailChangedNoticeMail(
                recipientName: $user->name,
                oldEmail: $oldEmail,
                newEmail: $newEmail,
            ));
        } catch (Throwable $exception) {
            report($exception);
        }

        return 'verified';
    }

    private function truncate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Str::limit($value, 1000, '');
    }
}
