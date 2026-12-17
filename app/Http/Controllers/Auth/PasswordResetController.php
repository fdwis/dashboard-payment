<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.password.request');
    }

    public function sendResetLink(
        Request $request,
        AuthRateLimiter $rateLimiter,
        SecurityEventService $events,
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
        ]);

        $email = trim((string) $validated['email']);
        $limiterKey = Str::lower($email).'|'.($request->ip() ?? '');

        if ($rateLimiter->tooManyAttempts('password_reset_request', $limiterKey)) {
            abort(429, 'Terlalu banyak permintaan reset password. Silakan coba lagi nanti.');
        }

        $rateLimiter->hit('password_reset_request', $limiterKey);

        $user = User::query()->where('email', $email)->first();

        if ($user instanceof User && $user->isActive()) {
            $token = Password::broker()->createToken($user);
            $expiresMinutes = max(1, (int) config('auth.passwords.users.expire', 60));
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            Mail::to($user->email)->queue(new ResetPasswordMail(
                recipientName: $user->name,
                resetUrl: $resetUrl,
                expiresMinutes: $expiresMinutes,
            ));

            $events->record('auth.password.reset_requested', $user, ['channel' => 'email'], $request);
        }

        return redirect()
            ->back()
            ->with('status', 'Jika email terdaftar, link reset password telah dikirim ke email Anda.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.password.reset', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(
        Request $request,
        AuthRateLimiter $rateLimiter,
        SessionSecurityService $sessionSecurity,
        SecurityEventService $events,
    ): RedirectResponse {
        $min = max(8, (int) config('dashboard.password.min_length', 8));
        $max = max($min, (int) config('dashboard.password.max_length', 255));

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', "min:{$min}", "max:{$max}"],
        ], [
            'token.required' => 'Token reset password tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => "Password minimal {$min} karakter.",
            'password.max' => "Password maksimal {$max} karakter.",
        ]);

        $ipKey = (string) ($request->ip() ?? '');

        if ($rateLimiter->tooManyAttempts('password_reset_submit', $ipKey)) {
            abort(429, 'Terlalu banyak percobaan reset password. Silakan coba lagi nanti.');
        }

        $rateLimiter->hit('password_reset_submit', $ipKey);

        $email = trim((string) $validated['email']);
        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User || ! $user->isActive() || ! Password::broker()->tokenExists($user, (string) $validated['token'])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Token reset password tidak valid atau sudah kedaluwarsa.']);
        }

        $user->password = (string) $validated['password'];
        $user->save();

        Password::broker()->deleteToken($user);
        $sessionSecurity->invalidateAllSessions($user);
        $sessionSecurity->clearRememberToken($user);

        $events->record('auth.password.reset_completed', $user, [
            'account_type' => $user->account_type,
            'organization_role' => $user->organization_role,
        ], $request);

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diperbarui. Silakan masuk kembali.');
    }
}
