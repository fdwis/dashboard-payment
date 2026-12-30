<?php

namespace App\Services\Sandbox;

use App\Exceptions\SandboxSwitchException;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalOrganizationService;
use App\Support\GatewayPayload;
use App\Support\SandboxHandoffSwitch;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

class SandboxHandoffService
{
    private const PREPARE_PATH = '/internal/sso/handoff/prepare';

    private const UNAVAILABLE_MESSAGE = 'Portal Sandbox sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.';

    private const INACTIVE_MESSAGE = 'Akun atau organisasi Anda tidak aktif sehingga Portal Sandbox tidak dapat dibuka.';

    private const EMAIL_LINK_REQUIRED_MESSAGE = 'Email Anda sudah ada di Portal Sandbox tetapi belum tertaut. Hubungi platform untuk penautan akun sandbox.';

    private const CONFLICT_MESSAGE = 'Portal Sandbox menolak permintaan pembukaan sandbox. Silakan coba lagi atau hubungi platform.';

    private const INVALID_RESPONSE_MESSAGE = 'Respons Portal Sandbox tidak dapat diproses.';

    private const GENERIC_MESSAGE = 'Gagal membuka Portal Sandbox. Silakan coba lagi.';

    public function __construct(
        private readonly PortalOrganizationService $organizations,
        private readonly BridgeAssertionSigner $signer,
        private readonly GatewayPayload $payload,
        private readonly SandboxHandoffSwitch $switch,
    ) {}

    /**
     * @return array{handoff_url: string, code: string, expires_at: ?string}
     */
    public function prepare(User $user): array
    {
        if (! $this->switch->enabledFor($user)) {
            throw new SandboxSwitchException('sandbox_disabled', self::GENERIC_MESSAGE);
        }

        if (! $user->isActive()) {
            throw new SandboxSwitchException('production_user_inactive', self::INACTIVE_MESSAGE);
        }

        if (! $user->isExternal() || ! $user->hasValidOrganizationContext()) {
            throw new SandboxSwitchException('production_user_invalid', self::GENERIC_MESSAGE);
        }

        $passwordHash = (string) $user->getRawOriginal('password');

        if ($passwordHash === '') {
            throw new SandboxSwitchException('production_password_unavailable', self::GENERIC_MESSAGE);
        }

        try {
            $organizationPayload = $this->organizations->profile($user);
        } catch (GatewayException $exception) {
            if ($exception->isOrganizationInactive()) {
                throw new SandboxSwitchException('production_organization_inactive', self::INACTIVE_MESSAGE);
            }

            throw new SandboxSwitchException('production_organization_unavailable', self::UNAVAILABLE_MESSAGE);
        }

        $organization = $this->payload->record($organizationPayload);
        $organizationId = (int) ($organization['id'] ?? $user->organization_id);

        if ($organizationId <= 0) {
            throw new SandboxSwitchException('production_organization_invalid', self::GENERIC_MESSAGE);
        }

        $organizationName = trim((string) ($organization['name'] ?? ''));

        if ($organizationName === '') {
            $organizationName = 'Organisasi '.$organizationId;
        }

        $organizationStatus = strtolower(trim((string) ($organization['status'] ?? 'active')));

        if ($organizationStatus !== User::STATUS_ACTIVE) {
            throw new SandboxSwitchException('production_organization_inactive', self::INACTIVE_MESSAGE);
        }

        $codeReferal = $organization['code_referal'] ?? null;

        if ($codeReferal !== null) {
            if (! is_string($codeReferal) && ! is_numeric($codeReferal)) {
                $codeReferal = null;
            } else {
                $codeReferal = trim((string) $codeReferal);

                if ($codeReferal === '') {
                    $codeReferal = null;
                }
            }
        }

        $payload = [
            'request_id' => (string) Str::uuid(),
            'production_user' => [
                'id' => (int) $user->getKey(),
                'name' => (string) $user->name,
                'email' => (string) $user->email,
                'role' => (string) $user->organization_role,
                'status' => (string) $user->status,
                'email_verified' => $user->email_verified_at !== null,
                'password_hash' => $passwordHash,
            ],
            'production_organization' => [
                'id' => $organizationId,
                'name' => $organizationName,
                'status' => $organizationStatus,
                'code_referal' => $codeReferal,
            ],
        ];

        try {
            $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new SandboxSwitchException('payload_encoding_failed', self::GENERIC_MESSAGE);
        }

        $portalUrl = $this->portalUrl();

        try {
            $assertion = $this->signer->sign($user, 'POST', self::PREPARE_PATH, '', $rawBody);
        } catch (Throwable) {
            throw new SandboxSwitchException('bridge_configuration_error', self::UNAVAILABLE_MESSAGE);
        }

        $timeout = max(1, (int) config('sandbox_environment.bridge.timeout_seconds', 2));

        try {
            $response = Http::withOptions([
                'http_errors' => false,
                'connect_timeout' => $timeout,
                'timeout' => $timeout,
            ])
                ->acceptJson()
                ->withHeaders([
                    'X-Sandbox-Bridge-Assertion' => $assertion,
                ])
                ->withBody($rawBody, 'application/json')
                ->send('POST', $portalUrl.self::PREPARE_PATH);
        } catch (Throwable) {
            throw new SandboxSwitchException('sandbox_unavailable', self::UNAVAILABLE_MESSAGE);
        }

        return $this->parseResponse($response);
    }

    private function portalUrl(): string
    {
        $portalUrl = trim((string) config('sandbox_environment.portal_url', ''));

        if ($portalUrl === '') {
            throw new SandboxSwitchException('portal_url_missing', self::UNAVAILABLE_MESSAGE);
        }

        $parts = parse_url($portalUrl);

        if (! is_array($parts)
            || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || ! isset($parts['host'])
            || ! is_string($parts['host'])
            || trim($parts['host']) === '') {
            throw new SandboxSwitchException('portal_url_invalid', self::UNAVAILABLE_MESSAGE);
        }

        return rtrim($portalUrl, '/');
    }

    /**
     * @return array{handoff_url: string, code: string, expires_at: ?string}
     */
    private function parseResponse(Response $response): array
    {
        $status = $response->status();
        $decoded = $this->decodeJson($response);

        if ($status >= 200 && $status < 300) {
            $record = $this->payload->record($decoded ?? []);
            $handoffUrl = $record['handoff_url'] ?? null;
            $code = $record['code'] ?? null;

            if (! is_string($handoffUrl)
                || ! $this->isAllowedHandoffUrl($handoffUrl)
                || ! is_string($code)
                || trim($code) === ''
                || strlen($code) > 512) {
                throw new SandboxSwitchException('sandbox_invalid_response', self::INVALID_RESPONSE_MESSAGE);
            }

            $expiresAt = $record['expires_at'] ?? null;

            return [
                'handoff_url' => $handoffUrl,
                'code' => $code,
                'expires_at' => is_string($expiresAt) ? $expiresAt : null,
            ];
        }

        $errorCode = $this->extractErrorCode($decoded);

        if ($status === 409) {
            if ($errorCode === 'sandbox_email_link_required') {
                throw new SandboxSwitchException('sandbox_email_link_required', self::EMAIL_LINK_REQUIRED_MESSAGE);
            }

            if (in_array($errorCode, [
                'production_user_inactive',
                'production_organization_inactive',
            ], true)) {
                throw new SandboxSwitchException($errorCode, self::INACTIVE_MESSAGE);
            }

            throw new SandboxSwitchException('sandbox_conflict', self::CONFLICT_MESSAGE);
        }

        if ($status === 401 || $status === 403) {
            throw new SandboxSwitchException('bridge_unauthorized', self::UNAVAILABLE_MESSAGE);
        }

        if ($status === 422) {
            throw new SandboxSwitchException('sandbox_validation_failed', self::GENERIC_MESSAGE);
        }

        throw new SandboxSwitchException('sandbox_unavailable', self::UNAVAILABLE_MESSAGE);
    }

    private function decodeJson(Response $response): ?array
    {
        $body = $response->body();

        if (trim($body) === '') {
            return null;
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function extractErrorCode(?array $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        foreach (['error', 'error_code', 'code'] as $key) {
            if (! isset($payload[$key]) || ! is_string($payload[$key])) {
                continue;
            }

            $code = strtolower(trim($payload[$key]));

            if ($code !== '' && preg_match('/^[a-z0-9_.-]{1,80}$/', $code) === 1) {
                return $code;
            }
        }

        return null;
    }

    private function isAllowedHandoffUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            && isset($parts['host'])
            && is_string($parts['host'])
            && trim($parts['host']) !== '';
    }
}
