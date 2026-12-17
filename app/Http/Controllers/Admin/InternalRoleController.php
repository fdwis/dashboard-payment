<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInternalRoleRequest;
use App\Models\User;
use App\Services\Admin\InternalRoleService;
use App\Support\GatewayPayload;
use App\Support\RootProtection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InternalRoleController extends Controller
{
    public function __construct(
        private readonly InternalRoleService $internalRoles,
        private readonly GatewayPayload $payload,
        private readonly RootProtection $rootProtection,
    ) {}

    public function index(Request $request): View
    {
        if (! $this->rootProtection->isRoot($request->user())) {
            abort(403);
        }

        $filters = [];

        if ($request->filled('search')) {
            $filters['search'] = $request->query('search');
        }

        $responsePayload = $this->internalRoles->paginateInternal($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);

        return view('admin.internal-users.index', [
            'paginator' => $paginator,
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
