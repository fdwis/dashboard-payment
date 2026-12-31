<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\SandboxSwitchException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Sandbox\SandboxHandoffService;
use App\Support\SandboxHandoffSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SandboxHandoffController extends Controller
{
    public function __construct(
        private readonly SandboxHandoffService $handoffService,
        private readonly SandboxHandoffSwitch $switch,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->switch->enabledFor($user)) {
            abort(404);
        }

        $request->attributes->set('dashboard.no_store', true);
        $request->attributes->set('dashboard.referrer_policy', 'no-referrer');

        try {
            $handoff = $this->handoffService->prepare($user);
        } catch (SandboxSwitchException $exception) {
            return redirect()
                ->route('portal.dashboard')
                ->with('error', $exception->userMessage());
        } catch (Throwable) {
            return redirect()
                ->route('portal.dashboard')
                ->with('error', 'Gagal membuka Portal Sandbox. Silakan coba lagi.');
        }

        $nonce = Str::random(32);
        $request->attributes->set('dashboard.csp_nonce', $nonce);
        $request->attributes->set('dashboard.csp_form_action_url', $handoff['handoff_url']);

        return view('portal.sandbox-handoff', [
            'handoffUrl' => $handoff['handoff_url'],
            'handoffCode' => $handoff['code'],
            'cspNonce' => $nonce,
        ]);
    }
}
