<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ReferralService;
use App\Services\Admin\WebhookKeyService;
use App\Services\Gateway\GatewayException;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use App\Support\UiValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebhookKeyController extends Controller
{
    public function __construct(
        private readonly WebhookKeyService $keys,
        private readonly ReferralService $referrals,
        private readonly GatewayPayload $payload,
        private readonly SecretReveal $secrets,
    ) {}

    public function index(Request $request, string $parent): View
    {
        $responsePayload = $this->keys->listForParent($request->user(), $parent);
        $items = $this->payload->items($responsePayload);
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);
        $revealedSecret = $this->secrets->consume();
        $referralParentData = [];

        try {
            $referralParentData = $this->payload->record($this->referrals->find($request->user(), $parent));
        } catch (GatewayException) {
            $referralParentData = [];
        }

        return view('admin.webhook-keys.index', [
            'parentId' => $parent,
            'referralParentLabel' => UiValue::referralParentLabel($referralParentData, 'Referral parent terpilih'),
            'paginator' => $paginator,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function store(Request $request, string $parent): RedirectResponse
    {
        $responsePayload = $this->keys->issue($request->user(), $parent);
        $secret = $this->payload->secret($responsePayload, ['server_key', 'signing_secret', 'signing_key', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'Signing Key Secret',
                $secret,
                'Salin dan simpan signing key ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }

        return redirect()
            ->route('admin.referral-clients.webhook-keys.index', $parent)
            ->with('status', 'Signing key berhasil diterbitkan.');
    }

    public function activate(Request $request, string $keyId): RedirectResponse
    {
        $this->keys->activate($request->user(), $keyId);

        return redirect()
            ->back()
            ->with('status', 'Signing key berhasil diaktifkan/dirotasi.');
    }

    public function revoke(Request $request, string $keyId): RedirectResponse
    {
        $this->keys->revoke($request->user(), $keyId);

        return redirect()
            ->back()
            ->with('status', 'Signing key berhasil dicabut.');
    }
}
