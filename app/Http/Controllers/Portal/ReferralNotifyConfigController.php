<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreReferralNotifyConfigRequest;
use App\Http\Requests\Portal\UpdateReferralNotifyConfigRequest;
use App\Services\Portal\PortalReferralNotifyConfigService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralNotifyConfigController extends Controller
{
    public function __construct(
        private readonly PortalReferralNotifyConfigService $configs,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['jenis_pembayaran_id', 'is_active', 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->configs->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);

        return view('portal.referral-notify-configs.index', [
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('portal.referral-notify-configs.create');
    }

    public function store(StoreReferralNotifyConfigRequest $request): RedirectResponse
    {
        $responsePayload = $this->configs->create($request->user(), [
            'referal_client_id' => (int) $request->validated('referal_client_id'),
            'jenis_pembayaran_id' => (int) $request->validated('jenis_pembayaran_id'),
            'display_name' => (string) $request->validated('display_name'),
        ]);
        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id', 'config_id']);

        if ($id !== null) {
            return redirect()
                ->route('portal.referral-notify-configs.show', $id)
                ->with('status', 'Config referral notify berhasil dibuat.');
        }

        return redirect()
            ->route('portal.referral-notify-configs.index')
            ->with('status', 'Config referral notify berhasil dibuat.');
    }

    public function show(Request $request, string $config): View
    {
        $responsePayload = $this->configs->find($request->user(), $config);
        $configData = $this->payload->redact($this->payload->record($responsePayload));
        $effectiveUrl = $this->payload->pick($configData, ['effective_url', 'url_efektif', 'notify_url', 'url']);
        $childUrl = $this->payload->pick($configData, ['url_notify', 'child_notify_url', 'url_anak', 'notify_url', 'url']);
        $approvalStatus = $this->payload->pick($configData, ['url_approval_status', 'approval_status', 'notify_url_status', 'url_status']);
        $effectiveUrlSource = $this->payload->pick($configData, ['effective_url_source']);
        $parentId = $this->payload->pick($configData, ['referal_client_id', 'referral_client_id', 'parent_id']);

        return view('portal.referral-notify-configs.show', [
            'configId' => $config,
            'configData' => $configData,
            'effectiveUrl' => $effectiveUrl,
            'effectiveUrlSource' => $effectiveUrlSource,
            'childUrl' => $childUrl,
            'approvalStatus' => $approvalStatus,
            'parentId' => $parentId,
        ]);
    }

    public function update(UpdateReferralNotifyConfigRequest $request, string $config): RedirectResponse
    {
        $this->configs->update($request->user(), $config, [
            'display_name' => (string) $request->validated('display_name'),
        ]);

        return redirect()
            ->route('portal.referral-notify-configs.show', $config)
            ->with('status', 'Config referral notify berhasil diperbarui.');
    }

    public function destroy(Request $request, string $config): RedirectResponse
    {
        $this->configs->archive($request->user(), $config);

        return redirect()
            ->route('portal.referral-notify-configs.index')
            ->with('status', 'Config referral notify berhasil diarsipkan.');
    }

    public function restore(Request $request, string $config): RedirectResponse
    {
        $this->configs->restore($request->user(), $config);

        return redirect()
            ->route('portal.referral-notify-configs.show', $config)
            ->with('status', 'Config referral notify berhasil dipulihkan.');
    }
}
