<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExternalUserRequest;
use App\Http\Requests\Admin\UpdateExternalUserStatusRequest;
use App\Models\User;
use App\Services\Admin\ExternalUserService;
use App\Services\Admin\OrganizationService;
use App\Services\Gateway\GatewayException;
use App\Support\GatewayPayload;
use App\Support\RootProtection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExternalUserController extends Controller
{
    public function __construct(
        private readonly ExternalUserService $externalUsers,
        private readonly OrganizationService $organizations,
        private readonly GatewayPayload $payload,
        private readonly RootProtection $rootProtection,
    ) {}

    public function index(Request $request, string $organization): View
    {
        $filters = [];

        foreach (['search', 'status', 'organization_role'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->externalUsers->paginate($request->user(), $organization, $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);

        return view('admin.organizations.users.index', [
            'organizationId' => $organization,
            'organizationName' => $this->organizationName($request, $organization),
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request, string $organization): View
    {
        return view('admin.organizations.users.create', [
            'organizationId' => $organization,
            'organizationName' => $this->organizationName($request, $organization),
        ]);
    }

    public function store(StoreExternalUserRequest $request, string $organization): RedirectResponse
    {
        $data = $request->validated();
        unset($data['password_confirmation']);

        $responsePayload = $this->externalUsers->create($request->user(), $organization, $data);
        $record = $this->payload->record($responsePayload);
        $userId = $this->payload->pick($record, ['id', 'user_id']);

        if ($userId !== null) {
            return redirect()
                ->route('admin.organizations.users.show', [
                    'organization' => $organization,
                    'user' => $userId,
                ])
                ->with('status', 'User eksternal berhasil dibuat. User tetap harus memverifikasi email sebelum login penuh.');
        }

        return redirect()
            ->route('admin.organizations.users.index', $organization)
            ->with('status', 'User eksternal berhasil dibuat. User tetap harus memverifikasi email sebelum login penuh.');
    }

    public function show(Request $request, string $organization, string $user): View
    {
        $responsePayload = $this->externalUsers->find($request->user(), $organization, $user);
        $userData = $this->payload->record($responsePayload);

        return view('admin.organizations.users.show', [
            'organizationId' => $organization,
            'organizationName' => $this->organizationName($request, $organization),
            'userId' => $user,
            'userData' => $userData,
        ]);
    }

    private function organizationName(Request $request, string $organizationId): string
    {
        try {
            $organizationData = $this->payload->record(
                $this->organizations->find($request->user(), $organizationId),
            );
        } catch (GatewayException) {
            $organizationData = [];
        }

        return (string) $this->payload->pick($organizationData, ['name'], 'Organisasi');
    }

    public function updateStatus(UpdateExternalUserStatusRequest $request, string $user): RedirectResponse
    {
        $userId = (int) $user;

        if ($userId <= 0 || $this->rootProtection->isProtectedRootId($userId)) {
            abort(403);
        }

        $target = User::query()->find($userId);

        if ($target !== null && ($target->isInternal() || $this->rootProtection->isProtectedRootAccount($target))) {
            abort(403);
        }

        $status = (string) $request->validated('status');

        $this->externalUsers->updateStatus($request->user(), $userId, $status);

        return redirect()
            ->back()
            ->with('status', $status === 'inactive'
                ? 'User eksternal berhasil dinonaktifkan.'
                : 'User eksternal berhasil diaktifkan.');
    }
}
