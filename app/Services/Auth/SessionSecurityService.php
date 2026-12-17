<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionSecurityService
{
    public function establishFullLogin(Request $request, User $user): void
    {
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $keys = $this->keys();
        $now = now()->toIso8601String();

        $request->session()->put($keys['full_login_at'], $now);
        $request->session()->put($keys['last_activity_at'], $now);
        $request->session()->forget($keys['mfa_pending']);
    }

    public function markMfaPending(Request $request, User $user): void
    {
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $keys = $this->keys();

        $request->session()->put($keys['mfa_pending'], $user->id);
        $request->session()->put($keys['last_activity_at'], now()->toIso8601String());
        $request->session()->forget($keys['full_login_at']);
    }

    public function markPendingVerification(Request $request, User $user): void
    {
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $keys = $this->keys();

        $request->session()->put($keys['last_activity_at'], now()->toIso8601String());
        $request->session()->forget($keys['full_login_at']);
        $request->session()->forget($keys['mfa_pending']);
    }

    public function logoutCurrent(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function clearRememberToken(User $user): void
    {
        $user->forceFill(['remember_token' => null])->save();
    }

    public function invalidateOtherSessions(User $user, ?string $currentSessionId): int
    {
        if (! $this->canTouchSessionTable()) {
            return 0;
        }

        $query = DB::table($this->sessionTable())->where('user_id', $user->id);

        if ($currentSessionId !== null && $currentSessionId !== '') {
            $query->where('id', '!=', $currentSessionId);
        }

        return $query->delete();
    }

    public function invalidateAllSessions(User $user): int
    {
        if (! $this->canTouchSessionTable()) {
            return 0;
        }

        return DB::table($this->sessionTable())->where('user_id', $user->id)->delete();
    }

    /**
     * @return array{last_activity_at: string, full_login_at: string, mfa_pending: string}
     */
    private function keys(): array
    {
        $keys = config('dashboard.session.keys', []);

        return [
            'last_activity_at' => $keys['last_activity_at'] ?? 'auth.last_activity_at',
            'full_login_at' => $keys['full_login_at'] ?? 'auth.full_login_at',
            'mfa_pending' => $keys['mfa_pending'] ?? 'auth.mfa_pending',
        ];
    }

    private function sessionTable(): string
    {
        return (string) config('session.table', 'sessions');
    }

    private function canTouchSessionTable(): bool
    {
        return config('session.driver') === 'database'
            && Schema::hasTable((string) config('session.table', 'sessions'));
    }
}
