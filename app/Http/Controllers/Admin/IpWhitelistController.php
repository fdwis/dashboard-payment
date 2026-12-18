<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreIpWhitelistRequest;
use App\Http\Requests\Admin\UpdateIpWhitelistRequest;
use App\Services\Admin\IpWhitelistService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IpWhitelistController extends Controller
{
    public function __construct(
        private readonly IpWhitelistService $whitelists,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['status', 'per_page', 'page'] as $key) {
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

        return view('admin.ip-whitelists.index', [
            'paginator' => $paginator,
            'filters' => $filters,
            'enforcementActive' => $enforcementActive,
        ]);
    }

    public function create(): View
    {
        return view('admin.ip-whitelists.create');
    }

    public function store(StoreIpWhitelistRequest $request): RedirectResponse
    {
        $responsePayload = $this->whitelists->create($request->user(), $request->validated());
        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id']);

        if ($id !== null) {
            return redirect()->route('admin.ip-whitelists.show', $id)->with('status', 'Entri IP whitelist berhasil ditambahkan.');
        }

        return redirect()->route('admin.ip-whitelists.index')->with('status', 'Entri IP whitelist berhasil ditambahkan.');
    }

    public function show(Request $request, string $id): View
    {
        $responsePayload = $this->whitelists->find($request->user(), $id);
        $entryData = $this->payload->record($responsePayload);
        $enforcementActive = (bool) $this->payload->pick($entryData, ['enforcement_active'], false);

        return view('admin.ip-whitelists.show', [
            'entryId' => $id,
            'entryData' => $entryData,
            'enforcementActive' => $enforcementActive,
        ]);
    }

    public function update(UpdateIpWhitelistRequest $request, string $id): RedirectResponse
    {
        $this->whitelists->update($request->user(), $id, $request->validated());

        return redirect()
            ->route('admin.ip-whitelists.show', $id)
            ->with('status', 'Entri IP whitelist berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->whitelists->revoke($request->user(), $id);

        return redirect()
            ->route('admin.ip-whitelists.index')
            ->with('status', 'Entri IP whitelist berhasil dinonaktifkan.');
    }
}
