<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\SandboxWebhookTestException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\SandboxWebhookTestRequest;
use App\Services\Portal\SandboxWebhookTestService;
use App\Support\SandboxEnvironmentGate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SandboxWebhookTestController extends Controller
{
    public function __construct(
        private readonly SandboxWebhookTestService $webhookTest,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        return $this->renderPage($request, null, null, null);
    }

    public function submit(SandboxWebhookTestRequest $request): View
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        $rawAction = $request->input(
            'action',
            $request->input('mode', $request->input('operation', $request->input('submit', 'payload'))),
        );
        $action = is_string($rawAction) ? strtolower(trim($rawAction)) : 'payload';

        if (in_array($action, ['send', 'send_webhook', 'webhook-send', 'kirim'], true)) {
            return $this->handleSend($request);
        }

        return $this->handleGenerate($request);
    }

    public function generatePayload(SandboxWebhookTestRequest $request): View
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        return $this->handleGenerate($request);
    }

    public function send(SandboxWebhookTestRequest $request): View
    {
        abort_unless(SandboxEnvironmentGate::active(), 404);

        return $this->handleSend($request);
    }

    private function handleGenerate(SandboxWebhookTestRequest $request): View
    {
        return $this->handle($request, 'payload');
    }

    private function handleSend(SandboxWebhookTestRequest $request): View
    {
        return $this->handle($request, 'send');
    }

    private function handle(SandboxWebhookTestRequest $request, string $mode): View
    {
        $billCode = (string) $request->validated('bill_code');
        $options = $this->optionsFromRequest($request);

        try {
            $result = $mode === 'send'
                ? $this->webhookTest->send($request->user(), $billCode, $options)
                : $this->webhookTest->generatePayload($request->user(), $billCode, $options);
        } catch (SandboxWebhookTestException $exception) {
            return $this->renderPage($request, $mode, null, $exception->userMessage());
        }

        return $this->renderPage($request, $mode, $result, null);
    }

    /**
     * @return array<string, string>
     */
    private function optionsFromRequest(SandboxWebhookTestRequest $request): array
    {
        $options = [];

        foreach (['event_id', 'trx_date', 'payment_channel'] as $key) {
            $value = $request->validated($key);

            if (is_string($value) && trim($value) !== '') {
                $options[$key] = trim($value);
            }
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>|null  $result
     */
    private function renderPage(
        Request $request,
        ?string $mode,
        ?array $result,
        ?string $error,
    ): View {
        return view('portal.webhook-test.index', [
            'mode' => $mode,
            'result' => $result,
            'error' => $error,
            'formInput' => [
                'bill_code' => (string) ($request->input('bill_code') ?? ''),
                'event_id' => (string) ($request->input('event_id') ?? ''),
                'trx_date' => (string) ($request->input('trx_date') ?? ''),
                'payment_channel' => (string) ($request->input('payment_channel') ?? ''),
            ],
        ]);
    }
}
