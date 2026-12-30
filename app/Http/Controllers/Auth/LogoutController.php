<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use App\Services\Sandbox\SandboxOutboxDispatcher;
use App\Services\Sandbox\SandboxOutboxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Throwable;

class LogoutController extends Controller
{
    public function __invoke(
        Request $request,
        SessionSecurityService $sessionSecurity,
        SecurityEventService $events,
        SandboxOutboxWriter $outboxWriter,
        SandboxOutboxDispatcher $outboxDispatcher,
    ): RedirectResponse {
        $user = $request->user();

        if ($user !== null) {
            $events->record('auth.logout', $user, [
                'account_type' => $user->account_type,
                'organization_role' => $user->organization_role,
            ], $request);
            $sessionSecurity->clearRememberToken($user);
        }

        $sessionSecurity->logoutCurrent($request);
        Cookie::queue(Cookie::forget((string) config('session.cookie')));

        if ($user instanceof User) {
            try {
                $outboxEvent = $outboxWriter->recordLogout($user);

                if ($outboxEvent !== null) {
                    $outboxDispatcher->deliverEvent((int) $outboxEvent->id);
                }
            } catch (Throwable) {
                // Logout production tetap sukses; event pending/siap retry oleh worker.
            }
        }

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar.');
    }
}
