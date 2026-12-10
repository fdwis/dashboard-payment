<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credentials)) {
            $exception = ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
            $exception->redirectTo = route('login');

            throw $exception;
        }

        $user = Auth::guard('web')->user();

        if ($user->status !== 'active') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $exception = ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
            $exception->redirectTo = route('login');

            throw $exception;
        }

        try {
            DB::connection('gateway_account')->table('audit_logs')->insert([
                'actor_user_id' => $user->getAuthIdentifier(),
                'subject_type' => 'user',
                'subject_id' => (string) $user->getAuthIdentifier(),
                'event' => 'user.login.succeeded',
            ]);
        } catch (Throwable $auditFailure) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Log::error('Login denied because the success audit could not be written.', [
                'user_id' => $user->getAuthIdentifier(),
                'exception_class' => $auditFailure::class,
            ]);

            $validationException = ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
            $validationException->redirectTo = route('login');

            throw $validationException;
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
