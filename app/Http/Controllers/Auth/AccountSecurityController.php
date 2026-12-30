<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateEmailRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Models\EmailChangeRequest;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\EmailChangeService;
use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalOrganizationService;
use App\Services\Sandbox\SandboxLinkedAccountPolicy;
use App\Services\Sandbox\SandboxOutboxDispatcher;
use App\Services\Sandbox\SandboxOutboxWriter;
use App\Support\AccountHome;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AccountSecurityController extends Controller
{
    public function __construct(
        private readonly SandboxLinkedAccountPolicy $sandboxLinks,
    ) {}

    public function show(
        Request $request,
        AccountHome $accountHome,
        PortalOrganizationService $organizations,
        GatewayPayload $payload,
    ): View {
        $user = $request->user();
        $pendingEmailChange = EmailChangeRequest::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();
        $organizationName = null;

        if ($user->isExternal()) {
            try {
                $organizationData = $payload->record($organizations->profile($user));
                $organizationName = $payload->pick($organizationData, ['name']);
            } catch (GatewayException) {
                $organizationName = null;
            }
        }

        $sandboxLinked = $this->sandboxLinks->isLinked($user);

        return view('auth.account-security', [
            'user' => $user,
            'pendingEmailChange' => $pendingEmailChange,
            'homePath' => $accountHome->pathFor($user),
            'organizationName' => is_string($organizationName) && trim($organizationName) !== '' ? $organizationName : null,
            'sandboxLinked' => $sandboxLinked,
            'sandboxPasswordMessage' => $sandboxLinked ? $this->sandboxLinks->passwordChangeMessage() : null,
        ]);
    }

    public function updatePassword(
        UpdatePasswordRequest $request,
        SessionSecurityService $sessionSecurity,
        SecurityEventService $events,
        SandboxOutboxWriter $outboxWriter,
        SandboxOutboxDispatcher $outboxDispatcher,
    ): RedirectResponse {
        $user = $request->user();

        if ($this->sandboxLinks->isLinked($user)) {
            $message = $this->sandboxLinks->passwordChangeMessage();

            return redirect()
                ->route('account.security')
                ->with('error', $message)
                ->withErrors(['password' => $message]);
        }

        $newPassword = (string) $request->validated('password');

        $outboxEvent = DB::transaction(function () use ($user, $newPassword, $outboxWriter) {
            $user->password = $newPassword;
            $user->save();

            return $outboxWriter->recordPasswordChanged(
                $user,
                (string) $user->getRawOriginal('password'),
            );
        });

        $request->session()->regenerate();
        $sessionSecurity->invalidateOtherSessions($user, $request->session()->getId());
        $sessionSecurity->clearRememberToken($user);

        $events->record('auth.password.changed', $user, [
            'account_type' => $user->account_type,
            'organization_role' => $user->organization_role,
        ], $request);

        if ($outboxEvent !== null) {
            try {
                $outboxDispatcher->dispatch($outboxEvent);
            } catch (Throwable) {
                // Event tetap pending untuk diproses worker/drain.
            }
        }

        return redirect()
            ->route('account.security')
            ->with('status', 'Password berhasil diperbarui. Sesi lain telah dikeluarkan.');
    }

    public function updateEmail(
        UpdateEmailRequest $request,
        AuthRateLimiter $rateLimiter,
        EmailChangeService $emailChange,
    ): RedirectResponse {
        $user = $request->user();
        $limiterKey = $user->id.'|'.($request->ip() ?? '');

        if ($rateLimiter->tooManyAttempts('email_change_request', $limiterKey)) {
            abort(429, 'Terlalu banyak permintaan perubahan email. Silakan coba lagi nanti.');
        }

        $rateLimiter->hit('email_change_request', $limiterKey);

        $emailChange->requestChange($user, (string) $request->validated('email'), $request);

        return redirect()
            ->route('account.security')
            ->with('status', 'Link verifikasi telah dikirim ke email baru. Email lama tetap aktif sampai verifikasi selesai.');
    }

    public function verifyEmailChange(
        Request $request,
        string $token,
        AuthRateLimiter $rateLimiter,
        EmailChangeService $emailChange,
    ): RedirectResponse {
        $limiterKey = (string) ($request->ip() ?? '');

        if ($rateLimiter->tooManyAttempts('email_change_verify', $limiterKey)) {
            abort(429, 'Terlalu banyak percobaan verifikasi perubahan email. Silakan coba lagi nanti.');
        }

        $rateLimiter->hit('email_change_verify', $limiterKey);

        $outcome = $emailChange->verifyChange($token, $request);

        if ($outcome === 'verified') {
            if ($request->user() !== null) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('login')
                ->with('status', 'Email berhasil diubah. Silakan masuk dengan email baru Anda.');
        }

        if ($request->user() !== null) {
            return redirect()
                ->route('account.security')
                ->with('error', 'Link verifikasi tidak valid atau sudah kedaluwarsa.');
        }

        return redirect()
            ->route('login')
            ->with('error', 'Link verifikasi tidak valid atau sudah kedaluwarsa.');
    }
}
