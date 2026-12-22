<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalOrganizationService;
use App\Services\Portal\PortalWebhookKeyService;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use App\Support\UiValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebhookKeyController extends Controller
{
    public function __construct(
        private readonly PortalWebhookKeyService $keys,
        private readonly PortalOrganizationService $organizations,
        private readonly GatewayPayload $payload,
        private readonly SecretReveal $secrets,
    ) {}

    public function index(Request $request, string $parentId): View
    {
        $responsePayload = $this->keys->listForParent($request->user(), $parentId);
        $items = array_map(
            fn (mixed $item): mixed => $this->payload->redact($item),
            $this->payload->items($responsePayload),
        );
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);
        $revealedSecret = $this->secrets->consume();
        $organizationData = [];

        try {
            $organizationData = $this->payload->record($this->organizations->profile($request->user()));
        } catch (GatewayException) {
            $organizationData = [];
        }

        $referralParentLabel = UiValue::referralParentLabel([
            'client_name' => $this->payload->pick($organizationData, ['client_name', 'oauth_client.name', 'oauth_client_name', 'name']),
            'client_id' => $this->payload->pick($organizationData, ['oauth_client_id', 'client_id']),
            'code_referal' => $this->payload->pick($organizationData, ['code_referal', 'referral_code']),
        ], 'Referral parent terpilih');

        return view('portal.webhook-keys.index', [
            'parentId' => $parentId,
            'referralParentLabel' => $referralParentLabel,
            'paginator' => $paginator,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function store(Request $request, string $parentId): RedirectResponse
    {
        $responsePayload = $this->keys->issue($request->user(), $parentId);
        $this->flashSecret($responsePayload);

        return redirect()
            ->route('portal.referral-clients.webhook-keys.index', $parentId)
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

    /**
     * @param  array<mixed>  $responsePayload
     */
    private function flashSecret(array $responsePayload): void
    {
        $secret = $this->payload->secret($responsePayload, ['server_key', 'signing_secret', 'signing_key', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'Signing Key Secret',
                $secret,
                'Salin dan simpan signing key ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }
    }
}
