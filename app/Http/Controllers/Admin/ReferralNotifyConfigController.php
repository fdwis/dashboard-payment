<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReferralNotifyConfigRequest;
use App\Http\Requests\Admin\UpdateReferralNotifyConfigRequest;
use App\Services\Admin\ReferralNotifyConfigService;
use App\Services\Admin\ReferralService;
use App\Services\Gateway\GatewayException;
use App\Support\GatewayPayload;
use App\Support\UiValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralNotifyConfigController extends Controller
{
    public function __construct(
        private readonly ReferralNotifyConfigService $configs,
        private readonly ReferralService $referrals,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['referal_client_id', 'jenis_pembayaran_id', 'is_active', 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->configs->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);

        return view('admin.referral-notify-configs.index', [
            'paginator' => $paginator,
            'filters' => $filters,
            'referralClients' => $this->referrals->options($request->user()),
            'paymentTypes' => $this->configs->paymentTypes($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.referral-notify-configs.create', [
            'referralClients' => $this->referrals->options($request->user()),
            'paymentTypes' => $this->configs->paymentTypes($request->user()),
        ]);
    }

    public function store(StoreReferralNotifyConfigRequest $request): RedirectResponse
    {
        $responsePayload = $this->configs->create($request->user(), $request->validated());
        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id', 'config_id']);

        if ($id !== null) {
            return redirect()
                ->route('admin.referral-notify-configs.show', $id)
                ->with('status', 'Config referral notify berhasil dibuat.');
        }

        return redirect()
            ->route('admin.referral-notify-configs.index')
            ->with('status', 'Config referral notify berhasil dibuat.');
    }

    public function show(Request $request, string $config): View
    {
        $responsePayload = $this->configs->find($request->user(), $config);
        $configData = $this->payload->record($responsePayload);
        $effectiveUrl = $this->payload->pick($configData, ['effective_url', 'url_efektif', 'notify_url', 'url']);
        $childUrl = $this->payload->pick($configData, ['url_notify', 'child_notify_url', 'url_anak', 'notify_url', 'url']);
        $approvalStatus = $this->payload->pick($configData, ['url_approval_status', 'approval_status', 'notify_url_status', 'url_status']);
        $effectiveUrlSource = $this->payload->pick($configData, ['effective_url_source']);
        $parentId = $this->payload->pick($configData, ['referal_client_id', 'referral_client_id', 'parent_id']);
        $referralParentData = [];

        if ($parentId !== null && $parentId !== '') {
            try {
                $referralParentData = $this->payload->record(
                    $this->referrals->find($request->user(), $parentId),
                );
            } catch (GatewayException) {
                $referralParentData = [];
            }
        }

        return view('admin.referral-notify-configs.show', [
            'configId' => $config,
            'configData' => $configData,
            'effectiveUrl' => $effectiveUrl,
            'effectiveUrlSource' => $effectiveUrlSource,
            'childUrl' => $childUrl,
            'approvalStatus' => $approvalStatus,
            'referralClientLabel' => UiValue::referralParentLabel($referralParentData, $parentId ?? 'Belum diatur'),
        ]);
    }

    public function update(UpdateReferralNotifyConfigRequest $request, string $config): RedirectResponse
    {
        $this->configs->update($request->user(), $config, $request->validated());

        return redirect()
            ->route('admin.referral-notify-configs.show', $config)
            ->with('status', 'Config referral notify berhasil diperbarui.');
    }

    public function destroy(Request $request, string $config): RedirectResponse
    {
        $this->configs->archive($request->user(), $config);

        return redirect()
            ->route('admin.referral-notify-configs.index')
            ->with('status', 'Config referral notify berhasil diarsipkan.');
    }

    public function restore(Request $request, string $config): RedirectResponse
    {
        $this->configs->restore($request->user(), $config);

        return redirect()
            ->route('admin.referral-notify-configs.show', $config)
            ->with('status', 'Config referral notify berhasil dipulihkan.');
    }
}
