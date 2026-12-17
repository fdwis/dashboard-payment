<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateOAuthClientRequest;
use App\Services\Portal\PortalOAuthClientService;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OAuthClientController extends Controller
{
    public function __construct(
        private readonly PortalOAuthClientService $clients,
        private readonly GatewayPayload $payload,
        private readonly SecretReveal $secrets,
    ) {}

    public function show(Request $request): View
    {
        $responsePayload = $this->clients->show($request->user());
        $clientData = $this->payload->redact($this->payload->record($responsePayload));
        $revealedSecret = $this->secrets->consume();

        return view('portal.oauth-client.show', [
            'clientData' => $clientData,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function update(UpdateOAuthClientRequest $request): RedirectResponse
    {
        $this->clients->update($request->user(), [
            'name' => (string) $request->validated('name'),
        ]);

        return redirect()
            ->route('portal.oauth-client.show')
            ->with('status', 'OAuth client berhasil diperbarui.');
    }

    public function regenerateSecret(Request $request): RedirectResponse
    {
        $responsePayload = $this->clients->regenerateSecret($request->user());
        $secret = $this->payload->secret($responsePayload, ['client_secret', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'OAuth Client Secret',
                $secret,
                'Salin dan simpan secret ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }

        return redirect()
            ->route('portal.oauth-client.show')
            ->with('status', 'Secret OAuth client berhasil diregenerasi.');
    }
}
