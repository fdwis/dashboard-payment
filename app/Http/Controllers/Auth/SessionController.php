<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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

        if (Auth::guard('web')->user()->status !== 'active') {
            Auth::guard('web')->logout();

            $exception = ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
            $exception->redirectTo = route('login');

            throw $exception;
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
