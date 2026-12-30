<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SandboxLinkException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LinkSandboxAccountRequest;
use App\Services\Admin\SandboxLinksService;
use App\Support\SandboxEnvironmentGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class SandboxLinkController extends Controller
{
    public function __construct(
        private readonly SandboxLinksService $sandboxLinks,
    ) {}

    public function index(): View
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        return view('admin.sandbox-links.index', [
            'organizationLinks' => $this->sandboxLinks->organizationLinks(),
            'userLinks' => $this->sandboxLinks->userLinks(),
        ]);
    }

    public function store(LinkSandboxAccountRequest $request): RedirectResponse
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        $productionOrganizationId = $request->validated('production_organization_id');

        try {
            $this->sandboxLinks->link(
                (int) $request->validated('production_user_id'),
                (int) $request->validated('sandbox_user_id'),
                $productionOrganizationId === null ? null : (int) $productionOrganizationId,
            );
        } catch (SandboxLinkException $exception) {
            return redirect()
                ->route('admin.sandbox-links.index')
                ->with('error', $exception->userMessage());
        } catch (Throwable) {
            return redirect()
                ->route('admin.sandbox-links.index')
                ->with('error', 'Penautan akun sandbox gagal. Silakan coba lagi.');
        }

        return redirect()
            ->route('admin.sandbox-links.index')
            ->with('status', 'Akun sandbox berhasil ditautkan.');
    }
}
