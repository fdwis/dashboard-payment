<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LogoutController extends Controller
{
    public function __invoke(
        Request $request,
        SessionSecurityService $sessionSecurity,
        SecurityEventService $events,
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

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar.');
    }
}
