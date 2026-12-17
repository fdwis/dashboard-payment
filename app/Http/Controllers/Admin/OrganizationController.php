<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrganizationRequest;
use App\Http\Requests\Admin\UpdateOrganizationRequest;
use App\Services\Admin\OrganizationService;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly OrganizationService $organizations,
        private readonly GatewayPayload $payload,
        private readonly SecretReveal $secrets,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request, ['search', 'status']);
        $responsePayload = $this->organizations->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);
        $revealedSecret = $this->secrets->consume();

        return view('admin.organizations.index', [
            'paginator' => $paginator,
            'filters' => $filters,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function create(): View
    {
        return view('admin.organizations.create');
    }

    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        $responsePayload = $this->organizations->create($request->user(), $request->validated());
        $secret = $this->payload->secret($responsePayload, ['client_secret', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'OAuth Client Secret',
                $secret,
                'Salin dan simpan secret ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }

        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id', 'organization_id']);

        if ($id !== null) {
            return redirect()
                ->route('admin.organizations.show', $id)
                ->with('status', 'Organisasi berhasil dibuat beserta OAuth client dan referral parent.');
        }

        return redirect()
            ->route('admin.organizations.index')
            ->with('status', 'Organisasi berhasil dibuat beserta OAuth client dan referral parent.');
    }

    public function show(Request $request, string $organization): View
    {
        $responsePayload = $this->organizations->find($request->user(), $organization);
        $organizationData = $this->payload->record($responsePayload);
        $revealedSecret = $this->secrets->consume();
        $organizationId = $organization;

        return view('admin.organizations.show', [
            'organizationId' => $organizationId,
            'organizationData' => $organizationData,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function update(UpdateOrganizationRequest $request, string $organization): RedirectResponse
    {
        $this->organizations->update($request->user(), $organization, $request->validated());

        return redirect()
            ->route('admin.organizations.show', $organization)
            ->with('status', 'Organisasi berhasil diperbarui.');
    }

    public function destroy(Request $request, string $organization): RedirectResponse
    {
        $this->organizations->revoke($request->user(), $organization);

        return redirect()
            ->route('admin.organizations.index')
            ->with('status', 'Organisasi dan OAuth client berhasil dinonaktifkan.');
    }

    /**
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    private function filters(Request $request, array $allowed): array
    {
        $filters = [];

        foreach ($allowed as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        return $filters;
    }
}
