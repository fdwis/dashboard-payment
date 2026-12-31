<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreReferralNotifyConfigRequest;
use App\Http\Requests\Portal\UpdateReferralNotifyConfigRequest;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalOrganizationService;
use App\Services\Portal\PortalReferralNotifyConfigService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralNotifyConfigController extends Controller
{
    public function __construct(
        private readonly PortalReferralNotifyConfigService $configs,
        private readonly PortalOrganizationService $organization,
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
            'paymentTypes' => $this->paymentTypes($request->user()),
            'referralClientContext' => $this->referralClientContext($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('portal.referral-notify-configs.create', [
            'referralClientContext' => $this->referralClientContext($request->user()),
            'paymentTypes' => $this->paymentTypes($request->user()),
        ]);
    }

    public function store(StoreReferralNotifyConfigRequest $request): RedirectResponse
    {
        $responsePayload = $this->configs->create($request->user(), [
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
            'referralClientContext' => $this->referralClientContext($request->user()),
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

    /**
     * @return array{client_name: mixed, client_id: mixed, code_referal: mixed, url_notify: mixed, url_approval_status: mixed}
     */
    private function referralClientContext(User $actor): array
    {
        try {
            $organizationData = $this->payload->record($this->organization->profile($actor));
        } catch (GatewayException) {
            $organizationData = [];
        }

        return [
            'client_name' => $this->payload->pick($organizationData, ['client_name', 'oauth_client.name', 'oauth_client_name', 'name']),
            'client_id' => $this->payload->pick($organizationData, ['oauth_client_id', 'client_id']),
            'code_referal' => $this->payload->pick($organizationData, ['code_referal', 'referral_code']),
            'url_notify' => $this->payload->pick($organizationData, ['url_notify', 'referral_parent.url_notify', 'referal_client.url_notify']),
            'url_approval_status' => $this->payload->pick($organizationData, ['url_approval_status', 'referral_parent.url_approval_status', 'referal_client.url_approval_status']),
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function paymentTypes(User $actor): array
    {
        $paymentTypes = [];

        foreach ($this->payload->items($this->configs->paymentTypes($actor)) as $item) {
            $id = $this->payload->pick($item, ['id']);
            $name = $this->payload->pick($item, ['name', 'nama']);

            if (is_numeric($id) && is_string($name) && trim($name) !== '') {
                $paymentTypes[] = [
                    'id' => (int) $id,
                    'name' => trim($name),
                ];
            }
        }

        return $paymentTypes;
    }
}
