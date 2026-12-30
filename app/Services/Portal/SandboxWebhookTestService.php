<?php

namespace App\Services\Portal;

use App\Exceptions\SandboxWebhookTestException;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Gateway\GatewayResponse;
use App\Services\Sandbox\SandboxInternalApiClient;
use App\Support\GatewayPayload;
use Throwable;

class SandboxWebhookTestService
{
    public function __construct(
        private readonly SandboxInternalApiClient $client,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function generatePayload(User $actor, string $billCode, array $options = []): array
    {
        return $this->call(fn () => $this->client->portalSandboxWebhookPayload(
            $actor,
            $billCode,
            $this->normalizeOptions($options),
        ));
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function send(User $actor, string $billCode, array $options = []): array
    {
        return $this->call(fn () => $this->client->portalSandboxWebhookSend(
            $actor,
            $billCode,
            $this->normalizeOptions($options),
        ));
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, string>
     */
    private function normalizeOptions(array $options): array
    {
        $normalized = [];

        foreach (['event_id', 'trx_date', 'payment_channel'] as $key) {
            $value = $options[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $normalized[$key] = trim($value);
            }
        }

        return $normalized;
    }

    /**
     * @param  callable(): GatewayResponse  $callback
     * @return array<string, mixed>
     */
    private function call(callable $callback): array
    {
        try {
            $response = $callback();
        } catch (GatewayException $exception) {
            throw $this->mapGatewayException($exception);
        } catch (Throwable) {
            throw new SandboxWebhookTestException(
                'sandbox_webhook_test_failed',
                'Permintaan webhook test gagal. Silakan coba lagi.',
            );
        }

        return $this->payload->record($response->data ?? []);
    }

    private function mapGatewayException(GatewayException $exception): SandboxWebhookTestException
    {
        if ($exception->isNotFound()) {
            return new SandboxWebhookTestException(
                'bill_not_found',
                'Tagihan tidak ditemukan atau bukan milik organisasi Anda.',
            );
        }

        if ($exception->isConflict()) {
            return new SandboxWebhookTestException(
                'webhook_test_conflict',
                'Permintaan webhook test ditolak: endpoint webhook atau signing key sandbox belum tersedia atau tidak valid.',
            );
        }

        if ($exception->isValidationFailed()) {
            return new SandboxWebhookTestException(
                'webhook_test_validation_failed',
                'Opsi webhook test tidak valid. Periksa event_id, trx_date, dan payment_channel.',
            );
        }

        if ($exception->isUnauthenticated() || $exception->isForbidden()) {
            return new SandboxWebhookTestException(
                'webhook_test_unauthorized',
                'Permintaan webhook test tidak diizinkan.',
            );
        }

        if ($exception->isRateLimited()) {
            return new SandboxWebhookTestException(
                'webhook_test_rate_limited',
                'Terlalu banyak permintaan webhook test. Silakan coba lagi nanti.',
            );
        }

        if ($exception->errorKey === 'gateway_configuration') {
            return new SandboxWebhookTestException(
                'webhook_test_configuration_error',
                'Integrasi API Sandbox belum dikonfigurasi dengan benar.',
            );
        }

        return new SandboxWebhookTestException(
            'webhook_test_unavailable',
            'Layanan API Sandbox sedang tidak dapat diakses. Silakan coba lagi.',
        );
    }
}
