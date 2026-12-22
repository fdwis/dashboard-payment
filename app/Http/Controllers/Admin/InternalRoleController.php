<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInternalRoleRequest;
use App\Models\User;
use App\Services\Admin\InternalRoleService;
use App\Support\RootProtection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InternalRoleController extends Controller
{
    public function __construct(
        private readonly InternalRoleService $internalRoles,
        private readonly RootProtection $rootProtection,
    ) {}

    public function index(Request $request): View
    {
        if (! $this->rootProtection->isRoot($request->user())) {
            abort(403);
        }

        $filters = [];
        $search = $request->query('search');

        if (is_string($search) && trim($search) !== '') {
            $filters['search'] = trim($search);
        }

        $requestedPerPage = (int) $request->query('per_page', 15);
        $perPage = in_array($requestedPerPage, [15, 25, 50, 100], true) ? $requestedPerPage : 15;

        if ($request->filled('per_page')) {
            $filters['per_page'] = $perPage;
        }

        return view('admin.internal-users.index', [
            'paginator' => $this->internalRoles->paginateInternal($filters, $perPage),
            'filters' => $filters,
            'rootIds' => $this->rootProtection->rootUserIds(),
        ]);
    }

    public function updateRole(UpdateInternalRoleRequest $request, string $user): RedirectResponse
    {
        if (! $this->rootProtection->isRoot($request->user())) {
            abort(403);
        }

        $userId = (int) $user;

        if ($userId <= 0 || $this->rootProtection->isProtectedRootId($userId)) {
            abort(403);
        }

        $target = User::query()->find($userId);

        if ($target === null || ! $target->isInternal() || $target->role === User::ROLE_SUPER_ADMIN) {
            abort(403);
        }

        $role = $request->validated('role');
        $role = $role === 'admin' ? 'admin' : null;

        $this->internalRoles->updateRole($request->user(), $userId, $role);

        return redirect()
            ->back()
            ->with('status', $role === 'admin'
                ? 'Role admin berhasil diberikan.'
                : 'Role admin berhasil dicabut.');
    }
}
