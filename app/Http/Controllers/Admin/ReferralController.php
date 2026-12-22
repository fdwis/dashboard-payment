<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReferralClientRequest;
use App\Http\Requests\Admin\UpdateReferralClientRequest;
use App\Services\Admin\OAuthClientService;
use App\Services\Admin\ReferralService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function __construct(
        private readonly ReferralService $referrals,
        private readonly OAuthClientService $oauthClients,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->referrals->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);

        return view('admin.referral-clients.index', [
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.referral-clients.create', [
            'oauthClients' => $this->oauthClients->options($request->user()),
        ]);
    }

    public function store(StoreReferralClientRequest $request): RedirectResponse
    {
        $responsePayload = $this->referrals->create($request->user(), $request->validated());
        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id', 'referal_client_id']);

        if ($id !== null) {
            return redirect()
                ->route('admin.referral-clients.show', $id)
                ->with('status', 'Referral parent berhasil dibuat.');
        }

        return redirect()
            ->route('admin.referral-clients.index')
            ->with('status', 'Referral parent berhasil dibuat.');
    }

    public function show(Request $request, string $referralClient): View
    {
        $responsePayload = $this->referrals->find($request->user(), $referralClient);
        $referralData = $this->payload->record($responsePayload);

        return view('admin.referral-clients.show', [
            'referralClientId' => $referralClient,
            'referralData' => $referralData,
        ]);
    }

    public function update(UpdateReferralClientRequest $request, string $referralClient): RedirectResponse
    {
        $this->referrals->update($request->user(), $referralClient, $request->validated());

        return redirect()
            ->route('admin.referral-clients.show', $referralClient)
            ->with('status', 'Referral parent berhasil diperbarui.');
    }
}
