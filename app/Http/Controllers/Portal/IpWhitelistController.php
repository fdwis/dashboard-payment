<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreIpWhitelistRequest;
use App\Http\Requests\Portal\UpdateIpWhitelistRequest;
use App\Services\Portal\PortalIpWhitelistService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IpWhitelistController extends Controller
{
    public function __construct(
        private readonly PortalIpWhitelistService $whitelists,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['search', 'status', 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->whitelists->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);
        $enforcementActive = (bool) $this->payload->pick(
            $this->payload->meta($responsePayload),
            ['enforcement_active'],
            (bool) $this->payload->pick($responsePayload, ['enforcement_active'], false),
        );

        return view('portal.ip-whitelists.index', [
            'paginator' => $paginator,
            'filters' => $filters,
            'enforcementActive' => $enforcementActive,
        ]);
    }

    public function create(): View
    {
        return view('portal.ip-whitelists.create');
    }

    public function store(StoreIpWhitelistRequest $request): RedirectResponse
    {
        $responsePayload = $this->whitelists->create($request->user(), [
            'cidr' => (string) $request->validated('cidr'),
            'label' => (string) ($request->validated('label') ?? ''),
        ]);
        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id']);

        if ($id !== null) {
            return redirect()
                ->route('portal.ip-whitelists.show', $id)
                ->with('status', 'Entri IP whitelist berhasil ditambahkan.');
        }

        return redirect()
            ->route('portal.ip-whitelists.index')
            ->with('status', 'Entri IP whitelist berhasil ditambahkan.');
    }

    public function show(Request $request, string $id): View
    {
        $responsePayload = $this->whitelists->find($request->user(), $id);
        $entryData = $this->payload->redact($this->payload->record($responsePayload));
        $enforcementActive = (bool) $this->payload->pick($entryData, ['enforcement_active'], false);

        return view('portal.ip-whitelists.show', [
            'entryId' => $id,
            'entryData' => $entryData,
            'enforcementActive' => $enforcementActive,
        ]);
    }

    public function update(UpdateIpWhitelistRequest $request, string $id): RedirectResponse
    {
        $this->whitelists->update($request->user(), $id, [
            'cidr' => (string) $request->validated('cidr'),
            'label' => (string) ($request->validated('label') ?? ''),
        ]);

        return redirect()
            ->route('portal.ip-whitelists.show', $id)
            ->with('status', 'Entri IP whitelist berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->whitelists->revoke($request->user(), $id);

        return redirect()
            ->route('portal.ip-whitelists.index')
            ->with('status', 'Entri IP whitelist berhasil dinonaktifkan.');
    }
}
