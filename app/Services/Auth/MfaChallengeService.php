<?php

namespace App\Services\Auth;

use App\Mail\MfaCodeMail;
use App\Models\MfaChallenge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MfaChallengeService
{
    public function __construct(private readonly SecurityEventService $events) {}

    public function issue(User $user, ?Request $request = null): MfaChallenge
    {
        $request ??= request();
        $this->invalidateActiveChallenges($user);

        $code = $this->generateCode();
        $ttlMinutes = max(1, (int) config('dashboard.mfa.otp_ttl_minutes', 5));
        $maxAttempts = max(1, (int) config('dashboard.mfa.max_attempts', 5));

        $challenge = MfaChallenge::create([
            'user_id' => $user->id,
            'channel' => MfaChallenge::CHANNEL_EMAIL,
            'code_hash' => $this->hashCode($code),
            'expires_at' => now()->addMinutes($ttlMinutes),
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'consumed_at' => null,
            'last_sent_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $this->truncate($request->userAgent()),
        ]);

        Mail::to($user->email)->queue(new MfaCodeMail(
            recipientName: $user->name,
            code: $code,
            ttlMinutes: $ttlMinutes,
        ));

        $this->events->record('auth.mfa.sent', $user, ['channel' => MfaChallenge::CHANNEL_EMAIL], $request);

        return $challenge;
    }

    public function activeChallengeFor(User $user): ?MfaChallenge
    {
        return MfaChallenge::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();
    }

    public function latestUnconsumedChallengeFor(User $user): ?MfaChallenge
    {
        return MfaChallenge::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array{status: string, available_in: int}
     */
    public function resend(User $user, ?Request $request = null): array
    {
        $request ??= request();
        $latest = $this->latestUnconsumedChallengeFor($user);
        $cooldown = max(1, (int) config('dashboard.mfa.resend_cooldown_seconds', 60));

        if ($latest !== null) {
            $availableAt = $latest->last_sent_at->copy()->addSeconds($cooldown);

            if ($availableAt->isFuture()) {
                $seconds = max(1, (int) ceil(now()->diffInSeconds($availableAt, true)));

                $this->events->record('auth.mfa.resend_cooldown', $user, [
                    'available_in' => $seconds,
                ], $request);

                return ['status' => 'cooldown', 'available_in' => $seconds];
            }
        }

        $this->issue($user, $request);

        return ['status' => 'sent', 'available_in' => 0];
    }

    /**
     * @return array{status: string, attempts_remaining?: int}
     */
    public function verify(User $user, string $code, ?Request $request = null): array
    {
        $request ??= request();
        $challenge = $this->latestUnconsumedChallengeFor($user);

        if ($challenge === null) {
            $this->events->record('auth.mfa.failed', $user, ['reason' => 'no_active_challenge'], $request);

            return ['status' => 'invalid'];
        }

        if ($challenge->expires_at->isPast()) {
            $challenge->forceFill(['consumed_at' => now()])->save();
            $this->events->record('auth.mfa.expired', $user, ['channel' => $challenge->channel], $request);

            return ['status' => 'expired'];
        }

        if ($challenge->attempts >= $challenge->max_attempts) {
            $challenge->forceFill(['consumed_at' => now()])->save();
            $this->events->record('auth.mfa.failed', $user, [
                'reason' => 'max_attempts',
                'attempts_remaining' => 0,
            ], $request);

            return ['status' => 'locked', 'attempts_remaining' => 0];
        }

        if (! hash_equals($challenge->code_hash, $this->hashCode($code))) {
            $challenge->increment('attempts');
            $challenge->refresh();
            $remaining = max(0, $challenge->max_attempts - $challenge->attempts);

            if ($challenge->attempts >= $challenge->max_attempts) {
                $challenge->forceFill(['consumed_at' => now()])->save();
                $this->events->record('auth.mfa.failed', $user, [
                    'reason' => 'max_attempts',
                    'attempts_remaining' => 0,
                ], $request);

                return ['status' => 'locked', 'attempts_remaining' => 0];
            }

            $this->events->record('auth.mfa.failed', $user, [
                'reason' => 'invalid_code',
                'attempts_remaining' => $remaining,
            ], $request);

            return ['status' => 'invalid', 'attempts_remaining' => $remaining];
        }

        $challenge->forceFill(['consumed_at' => now()])->save();
        $this->events->record('auth.mfa.succeeded', $user, ['channel' => $challenge->channel], $request);

        return ['status' => 'success'];
    }

    public function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function invalidateActiveChallenges(User $user): void
    {
        MfaChallenge::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    private function generateCode(): string
    {
        $length = max(4, (int) config('dashboard.mfa.otp_length', 6));
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    private function truncate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Str::limit($value, 1000, '');
    }
}
