<?php

namespace App\Services\Admin;

use App\Exceptions\SandboxLinkException;
use App\Models\SandboxOrganizationLink;
use App\Models\SandboxUserLink;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Sandbox\SandboxInternalApiClient;
use App\Support\GatewayPayload;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class SandboxLinksService
{
    public function __construct(
        private readonly SandboxInternalApiClient $client,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @return Collection<int, SandboxOrganizationLink>
     */
    public function organizationLinks(): Collection
    {
        return SandboxOrganizationLink::query()
            ->orderBy('production_organization_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, SandboxUserLink>
     */
    public function userLinks(): Collection
    {
        return SandboxUserLink::query()
            ->with('sandboxUser')
            ->orderBy('production_user_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function link(
        int $productionUserId,
        int $sandboxUserId,
        ?int $productionOrganizationId = null,
    ): array {
        $gatewayPayload = [
            'production_user_id' => $productionUserId,
            'sandbox_user_id' => $sandboxUserId,
        ];

        if ($productionOrganizationId !== null) {
            $gatewayPayload['production_organization_id'] = $productionOrganizationId;
        }

        try {
            $response = $this->client->usersLink($gatewayPayload);
        } catch (GatewayException $exception) {
            throw $this->mapGatewayException($exception);
        } catch (Throwable) {
            throw new SandboxLinkException(
                'sandbox_link_failed',
                'Penautan akun sandbox gagal. Silakan coba lagi.',
            );
        }

        $record = $this->payload->record($response->data ?? []);
        $this->syncLocalLink($record, $productionUserId, $sandboxUserId, $productionOrganizationId);

        return $record;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function syncLocalLink(
        array $record,
        int $productionUserId,
        int $sandboxUserId,
        ?int $productionOrganizationId,
    ): void {
        $responseProductionUserId = (int) ($record['production_user_id'] ?? 0);
        $responseSandboxUserId = (int) ($record['sandbox_user_id'] ?? 0);

        if ($responseProductionUserId > 0 && $responseProductionUserId !== $productionUserId) {
            return;
        }

        if ($responseSandboxUserId > 0 && $responseSandboxUserId !== $sandboxUserId) {
            return;
        }

        $sandboxUser = User::query()->find($sandboxUserId);

        if (! $sandboxUser instanceof User) {
            return;
        }

        $organizationId = $productionOrganizationId
            ?? (int) ($record['production_organization_id'] ?? 0);

        if ($organizationId <= 0) {
            $organizationId = (int) ($sandboxUser->organization_id ?? 0);
        }

        if ($organizationId <= 0) {
            return;
        }

        $existing = SandboxUserLink::query()
            ->where('production_user_id', $productionUserId)
            ->orWhere('sandbox_user_id', $sandboxUserId)
            ->first();

        if ($existing instanceof SandboxUserLink
            && ((int) $existing->production_user_id !== $productionUserId
                || (int) $existing->sandbox_user_id !== $sandboxUserId)) {
            return;
        }

        SandboxUserLink::query()->updateOrCreate(
            ['production_user_id' => $productionUserId],
            [
                'production_organization_id' => $organizationId,
                'sandbox_user_id' => $sandboxUserId,
                'last_synced_at' => now(),
            ],
        );
    }

    private function mapGatewayException(GatewayException $exception): SandboxLinkException
    {
        if ($exception->isConflict()) {
            return new SandboxLinkException(
                'sandbox_link_conflict',
                'Penautan ditolak: akun sudah tertaut atau data duplikat/konflik organisasi.',
            );
        }

        if ($exception->isNotFound()) {
            return new SandboxLinkException(
                'sandbox_link_not_found',
                'Akun sandbox atau data organisasi tidak ditemukan.',
            );
        }

        if ($exception->isValidationFailed()) {
            return new SandboxLinkException(
                'sandbox_link_validation_failed',
                'Data penautan tidak valid.',
            );
        }

        if ($exception->isUnauthenticated() || $exception->isForbidden()) {
            return new SandboxLinkException(
                'sandbox_link_unauthorized',
                'Permintaan penautan ke API Sandbox tidak diizinkan.',
            );
        }

        if ($exception->errorKey === 'gateway_configuration') {
            return new SandboxLinkException(
                'sandbox_link_configuration_error',
                'Integrasi API Sandbox belum dikonfigurasi dengan benar.',
            );
        }

        return new SandboxLinkException(
            'sandbox_link_unavailable',
            'Layanan API Sandbox sedang tidak dapat diakses. Silakan coba lagi.',
        );
    }
}
