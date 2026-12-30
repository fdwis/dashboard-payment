<?php

namespace App\Services\Sandbox;

use App\Exceptions\SandboxHandoffException;
use App\Models\SandboxHandoffCode;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Gateway\GatewayResponse;
use App\Support\GatewayPayload;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HandoffPrepareService
{
    public function __construct(
        private readonly SandboxInternalApiClient $client,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     handoff_url: string,
     *     code: string,
     *     expires_at: string,
     *     sandbox_user_id: int,
     *     sandbox_organization_id: int
     * }
     */
    public function prepare(array $validated): array
    {
        $requestId = strtolower((string) $validated['request_id']);
        $productionUser = $validated['production_user'];
        $productionOrganization = $validated['production_organization'];

        if (($productionUser['status'] ?? null) !== 'active') {
            throw new SandboxHandoffException(409, 'production_user_inactive');
        }

        if (($productionOrganization['status'] ?? null) !== 'active') {
            throw new SandboxHandoffException(409, 'production_organization_inactive');
        }

        $productionOrganizationId = (int) $productionOrganization['id'];
        $productionUserId = (int) $productionUser['id'];
        $emailVerified = array_key_exists('email_verified', $productionUser)
            ? filter_var($productionUser['email_verified'], FILTER_VALIDATE_BOOL)
            : true;

        $tenantRecord = $this->gatewayRecord(fn (): GatewayResponse => $this->client->tenantsEnsure([
            'production_organization_id' => $productionOrganizationId,
            'name' => (string) $productionOrganization['name'],
            'code_referal' => $productionOrganization['code_referal'] ?? null,
        ]));

        $sandboxOrganizationId = (int) ($tenantRecord['sandbox_organization_id'] ?? 0);

        if ($sandboxOrganizationId <= 0) {
            throw new SandboxHandoffException(502, 'sandbox_gateway_invalid_response');
        }

        $userRecord = $this->gatewayRecord(fn (): GatewayResponse => $this->client->usersEnsure([
            'production_user_id' => $productionUserId,
            'production_organization_id' => $productionOrganizationId,
            'name' => (string) $productionUser['name'],
            'email' => (string) $productionUser['email'],
            'organization_role' => (string) $productionUser['role'],
            'status' => 'active',
        ]));

        $sandboxUserId = (int) ($userRecord['sandbox_user_id'] ?? 0);

        if ($sandboxUserId <= 0) {
            throw new SandboxHandoffException(502, 'sandbox_gateway_invalid_response');
        }

        if (isset($userRecord['sandbox_organization_id'])
            && (int) $userRecord['sandbox_organization_id'] > 0
            && (int) $userRecord['sandbox_organization_id'] !== $sandboxOrganizationId) {
            throw new SandboxHandoffException(409, 'sandbox_tenant_conflict');
        }

        $handoffUrl = $this->handoffUrl();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $code = $this->generateCode();
            $codeHash = hash('sha256', $code);
            $expiresAt = now()->addSeconds(60);

            try {
                $row = DB::transaction(function () use (
                    $requestId,
                    $productionUser,
                    $emailVerified,
                    $sandboxUserId,
                    $sandboxOrganizationId,
                    $codeHash,
                    $expiresAt,
                ): SandboxHandoffCode {
                    $this->syncSandboxUser(
                        $sandboxUserId,
                        $sandboxOrganizationId,
                        $productionUser,
                        $emailVerified,
                    );

                    $existing = SandboxHandoffCode::query()
                        ->where('production_request_id', $requestId)
                        ->lockForUpdate()
                        ->first();

                    if ($existing !== null) {
                        if ((int) $existing->production_user_id !== (int) $productionUser['id']
                            || (int) $existing->sandbox_user_id !== $sandboxUserId) {
                            throw new SandboxHandoffException(409, 'handoff_request_conflict');
                        }

                        $existing->forceFill([
                            'code_hash' => $codeHash,
                            'expires_at' => $expiresAt,
                            'consumed_at' => null,
                        ])->save();

                        return $existing->fresh();
                    }

                    return SandboxHandoffCode::query()->create([
                        'code_hash' => $codeHash,
                        'production_user_id' => (int) $productionUser['id'],
                        'sandbox_user_id' => $sandboxUserId,
                        'production_request_id' => $requestId,
                        'expires_at' => $expiresAt,
                        'consumed_at' => null,
                    ]);
                });

                return [
                    'handoff_url' => $handoffUrl,
                    'code' => $code,
                    'expires_at' => $row->expires_at->toIso8601String(),
                    'sandbox_user_id' => $sandboxUserId,
                    'sandbox_organization_id' => $sandboxOrganizationId,
                ];
            } catch (UniqueConstraintViolationException $exception) {
                $existing = SandboxHandoffCode::query()
                    ->where('production_request_id', $requestId)
                    ->first();

                if ($existing !== null) {
                    if ((int) $existing->production_user_id !== (int) $productionUser['id']
                        || (int) $existing->sandbox_user_id !== $sandboxUserId) {
                        throw new SandboxHandoffException(409, 'handoff_request_conflict');
                    }

                    if ($attempt === 2) {
                        throw new SandboxHandoffException(409, 'handoff_request_conflict');
                    }

                    continue;
                }

                if ($attempt === 2) {
                    throw new SandboxHandoffException(502, 'sandbox_handoff_conflict');
                }
            }
        }

        throw new SandboxHandoffException(502, 'sandbox_handoff_conflict');
    }

    /**
     * @param  array<string, mixed>  $productionUser
     */
    private function syncSandboxUser(
        int $sandboxUserId,
        int $sandboxOrganizationId,
        array $productionUser,
        bool $emailVerified,
    ): User {
        $email = (string) $productionUser['email'];
        $name = (string) $productionUser['name'];
        $role = (string) $productionUser['role'];
        $status = (string) $productionUser['status'];
        $passwordHash = (string) $productionUser['password_hash'];

        $emailOwner = User::query()
            ->where('email', $email)
            ->whereKeyNot($sandboxUserId)
            ->first();

        if ($emailOwner !== null) {
            throw new SandboxHandoffException(409, 'sandbox_email_link_required');
        }

        $user = User::query()->find($sandboxUserId);

        if ($user === null) {
            $user = new User;
            $user->forceFill([
                'id' => $sandboxUserId,
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'email_verified_at' => $emailVerified ? now() : null,
                'role' => null,
                'account_type' => User::ACCOUNT_TYPE_EXTERNAL,
                'organization_id' => $sandboxOrganizationId,
                'organization_role' => $role,
                'status' => $status,
            ])->save();
        } else {
            $emailChanged = $user->email !== $email;

            $user->name = $name;
            $user->email = $email;
            $user->forceFill([
                'role' => null,
                'account_type' => User::ACCOUNT_TYPE_EXTERNAL,
                'organization_id' => $sandboxOrganizationId,
                'organization_role' => $role,
                'status' => $status,
            ]);

            if (! $emailVerified) {
                $user->email_verified_at = null;
            } elseif ($emailChanged || $user->email_verified_at === null) {
                $user->email_verified_at = now();
            }

            if ($user->isDirty()) {
                $user->save();
            }
        }

        if (! hash_equals((string) $user->getRawOriginal('password'), $passwordHash)) {
            User::query()->whereKey($user->id)->update(['password' => $passwordHash]);
        }

        return $user;
    }

    private function generateCode(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function handoffUrl(): string
    {
        $portalUrl = config('sandbox_environment.portal_url');

        if (! is_string($portalUrl) || trim($portalUrl) === '') {
            $portalUrl = config('app.url');
        }

        $base = rtrim(trim((string) $portalUrl), '/');

        if ($base === '') {
            throw new SandboxHandoffException(500, 'sandbox_handoff_configuration_error');
        }

        return $base.'/auth/handoff';
    }

    private function gatewayRecord(callable $callback): array
    {
        try {
            $response = $callback();
        } catch (GatewayException $exception) {
            $errorCode = strtolower((string) ($exception->errorCode ?? ''));
            $message = strtolower($exception->getMessage());

            if ($exception->statusCode === 409
                && ($errorCode === 'sandbox_email_link_required'
                    || str_contains($errorCode, 'sandbox_email_link_required')
                    || str_contains($message, 'sandbox_email_link_required')
                    || str_contains($message, 'sandbox email link'))) {
                throw new SandboxHandoffException(409, 'sandbox_email_link_required');
            }

            if ($exception->isValidationFailed()) {
                throw new SandboxHandoffException(422, 'sandbox_validation_failed');
            }

            if ($exception->isConflict()) {
                throw new SandboxHandoffException(409, $exception->errorCode ?: 'sandbox_conflict');
            }

            throw new SandboxHandoffException(502, 'sandbox_gateway_unavailable');
        }

        return $this->payload->record($response->data ?? []);
    }
}
