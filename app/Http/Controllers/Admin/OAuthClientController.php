<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOAuthClientRequest;
use App\Http\Requests\Admin\UpdateOAuthClientRequest;
use App\Services\Admin\OAuthClientService;
use App\Services\Support\SecretReveal;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OAuthClientController extends Controller
{
    public function __construct(
        private readonly OAuthClientService $clients,
        private readonly GatewayPayload $payload,
        private readonly SecretReveal $secrets,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['revoked', 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->clients->paginate($request->user(), $filters);
        $paginator = $this->payload->paginator($responsePayload, $request);
        $revealedSecret = $this->secrets->consume();

        return view('admin.oauth-clients.index', [
            'paginator' => $paginator,
            'filters' => $filters,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function create(): View
    {
        return view('admin.oauth-clients.create');
    }

    public function store(StoreOAuthClientRequest $request): RedirectResponse
    {
        $responsePayload = $this->clients->create($request->user(), $request->validated());
        $secret = $this->payload->secret($responsePayload, ['client_secret', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'OAuth Client Secret',
                $secret,
                'Salin dan simpan secret ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }

        $record = $this->payload->record($responsePayload);
        $id = $this->payload->pick($record, ['id', 'client_id']);

        if ($id !== null) {
            return redirect()->route('admin.oauth-clients.show', $id)->with('status', 'OAuth client berhasil dibuat.');
        }

        return redirect()->route('admin.oauth-clients.index')->with('status', 'OAuth client berhasil dibuat.');
    }

    public function show(Request $request, string $client): View
    {
        $responsePayload = $this->clients->find($request->user(), $client);
        $clientData = $this->payload->record($responsePayload);
        $revealedSecret = $this->secrets->consume();
        $clientId = $client;

        return view('admin.oauth-clients.show', [
            'clientId' => $clientId,
            'clientData' => $clientData,
            'revealedSecret' => $revealedSecret,
        ]);
    }

    public function update(UpdateOAuthClientRequest $request, string $client): RedirectResponse
    {
        $this->clients->update($request->user(), $client, $request->validated());

        return redirect()
            ->route('admin.oauth-clients.show', $client)
            ->with('status', 'OAuth client berhasil diperbarui.');
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        $this->clients->revoke($request->user(), $client);

        return redirect()
            ->route('admin.oauth-clients.index')
            ->with('status', 'OAuth client berhasil dicabut.');
    }

    public function regenerateSecret(Request $request, string $client): RedirectResponse
    {
        $responsePayload = $this->clients->regenerateSecret($request->user(), $client);
        $secret = $this->payload->secret($responsePayload, ['client_secret', 'secret', 'plain_secret']);

        if ($secret !== null) {
            $this->secrets->flash(
                'OAuth Client Secret',
                $secret,
                'Salin dan simpan secret ini sekarang. Secret hanya ditampilkan sekali dan tidak dapat dilihat ulang.',
            );
        }

        return redirect()
            ->route('admin.oauth-clients.show', $client)
            ->with('status', 'Secret OAuth client berhasil diregenerasi.');
    }
}
