<?php

namespace App\Support;

use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use App\Services\Gateway\GatewayException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class GatewayErrorHandler
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_INPUT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'secret',
        'client_secret',
        'signing_key',
        'private_key',
        'otp',
        'code',
        'assertion',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    private const FIELD_ERROR_ALIASES = [
        'url_notify' => 'url',
    ];

    public function __construct(
        private readonly SessionSecurityService $sessionSecurity,
        private readonly SecurityEventService $events,
    ) {}

    public function render(Request $request, GatewayException $exception): Response
    {
        Log::warning('Gateway request failed.', [
            'request_id' => $exception->requestId,
            'status_code' => $exception->statusCode,
            'error_key' => $exception->errorKey,
        ]);

        if ($exception->isUnauthenticated()) {
            return $this->renderUnauthenticated($request, $exception);
        }

        if ($request->routeIs('portal.*') && $exception->isOrganizationInactive()) {
            return $this->renderOrganizationBlocked($request, $exception);
        }

        if ($request->expectsJson()) {
            return $this->renderJson($exception);
        }

        if ($exception->isForbidden()) {
            return $this->renderErrorPage(
                status: 403,
                title: 'Akses Ditolak',
                message: $exception->getMessage(),
                requestId: $exception->requestId,
            );
        }

        if ($exception->isNotFound()) {
            return $this->renderErrorPage(
                status: 404,
                title: 'Data Tidak Ditemukan',
                message: $exception->getMessage(),
                requestId: $exception->requestId,
            );
        }

        if ($exception->isConflict()) {
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }

        if ($exception->isValidationFailed()) {
            $fieldErrors = $this->normalizeFormFieldErrors($request, $exception->fieldErrors);

            if ($fieldErrors === []) {
                $fieldErrors = ['gateway' => [$exception->getMessage()]];
            }

            return redirect()
                ->back()
                ->withErrors($fieldErrors)
                ->withInput($request->except(self::SENSITIVE_INPUT_KEYS));
        }

        if ($exception->isRateLimited()) {
            $response = $this->renderErrorPage(
                status: 429,
                title: 'Terlalu Banyak Permintaan',
                message: $exception->getMessage(),
                requestId: $exception->requestId,
            );

            if ($exception->retryAfterSeconds !== null) {
                $response->headers->set('Retry-After', (string) $exception->retryAfterSeconds);
            }

            return $response;
        }

        if ($exception->errorKey === 'invalid_response') {
            return $this->renderErrorPage(
                status: 502,
                title: 'Terjadi Kesalahan',
                message: $exception->getMessage(),
                requestId: $exception->requestId,
            );
        }

        if ($exception->isUnavailable()) {
            if (in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
                return $this->renderErrorPage(
                    status: 503,
                    title: 'Layanan Tidak Tersedia',
                    message: $exception->getMessage(),
                    requestId: $exception->requestId,
                );
            }

            return redirect()
                ->back()
                ->with('error', 'Layanan Payment Gateway tidak dapat diakses. Periksa status data sebelum mencoba lagi.');
        }

        return $this->renderErrorPage(
            status: 502,
            title: 'Terjadi Kesalahan',
            message: $exception->getMessage(),
            requestId: $exception->requestId,
        );
    }

    /**
     * @param  array<string, list<string>>  $fieldErrors
     * @return array<string, list<string>>
     */
    private function normalizeFormFieldErrors(Request $request, array $fieldErrors): array
    {
        $normalized = [];

        foreach ($fieldErrors as $field => $messages) {
            $target = self::FIELD_ERROR_ALIASES[$field] ?? $field;
            $isRenderedField = $target === 'gateway' || $request->exists($target);

            if (! $isRenderedField) {
                $target = 'gateway';
            }

            foreach ($messages as $message) {
                $normalized[$target][] = $message;
            }
        }

        return array_map(
            static fn (array $messages): array => array_values(array_unique($messages)),
            $normalized,
        );
    }

    private function renderUnauthenticated(Request $request, GatewayException $exception): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $this->events->record('auth.gateway.unauthenticated', $user, [
                'reason' => 'gateway_unauthorized',
                'request_id' => $exception->requestId,
            ], $request);
        }

        $this->sessionSecurity->logoutCurrent($request);
        Cookie::queue(Cookie::forget((string) config('session.cookie')));

        if ($request->expectsJson()) {
            return $this->renderJson($exception);
        }

        return redirect()
            ->route('login')
            ->with('error', $exception->getMessage());
    }

    private function renderOrganizationBlocked(Request $request, GatewayException $exception): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $this->events->record('auth.portal.organization_inactive', $user, [
                'reason' => $exception->errorCode ?: 'organization_inactive',
                'organization_role' => $user->organization_role,
                'request_id' => $exception->requestId,
            ], $request);
        }

        $message = 'Akses organisasi telah dihentikan. Hubungi administrator Payment Gateway.';

        $this->sessionSecurity->logoutCurrent($request);
        Cookie::queue(Cookie::forget((string) config('session.cookie')));

        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'message' => $message,
                'request_id' => $exception->requestId,
            ], fn ($value) => $value !== null), 403);
        }

        return response()->view('portal.blocked', [
            'message' => $message,
            'requestId' => $exception->requestId,
        ], 403);
    }

    private function renderJson(GatewayException $exception): JsonResponse
    {
        $status = $this->jsonStatus($exception);
        $payload = [
            'message' => $exception->getMessage(),
        ];

        if ($exception->fieldErrors !== []) {
            $payload['errors'] = $exception->fieldErrors;
        }

        if ($exception->requestId !== null) {
            $payload['request_id'] = $exception->requestId;
        }

        $response = response()->json($payload, $status);

        if ($exception->isRateLimited() && $exception->retryAfterSeconds !== null) {
            $response->headers->set('Retry-After', (string) $exception->retryAfterSeconds);
        }

        return $response;
    }

    private function jsonStatus(GatewayException $exception): int
    {
        $status = $exception->statusCode;

        if ($exception->isUnavailable() || $status < 400 || $status > 599) {
            return 503;
        }

        return $status;
    }

    private function renderErrorPage(int $status, string $title, string $message, ?string $requestId): Response
    {
        return response()->view('errors.gateway', [
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'requestId' => $requestId,
        ], $status);
    }
}
