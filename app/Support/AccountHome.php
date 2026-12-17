<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

class AccountHome
{
    public function pathFor(User $user): string
    {
        if ($user->isInternal()) {
            return Route::has('admin.dashboard')
                ? route('admin.dashboard', [], false)
                : '/admin/dashboard';
        }

        if ($user->isExternal()) {
            return Route::has('portal.dashboard')
                ? route('portal.dashboard', [], false)
                : '/portal/dashboard';
        }

        abort(403);
    }

    public function redirectFor(User $user): RedirectResponse
    {
        return redirect()->to($this->pathFor($user));
    }
}
