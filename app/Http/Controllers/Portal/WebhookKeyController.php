<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalWebhookKeyService;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebhookKeyController extends Controller
{
    public function __construct(
        private readonly PortalWebhookKeyService $keys,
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

        return view('portal.webhook-keys.index', [
            'parentId' => $parentId,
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
        $responsePayload = $this->keys->activate($request->user(), $keyId);
        $this->flashSecret($responsePayload);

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
        $secret = $this->payload->secret($responsePayload, ['signing_secret', 'signing_key', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'Signing Key Secret',
                $secret,
                'Salin dan simpan signing key ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }
    }
}
