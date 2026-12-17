<?php

namespace App\Services\Gateway;

use Illuminate\Support\Str;

class GatewayErrorMapper
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function map(?int $status, mixed $payload = null, ?string $requestId = null, array $headers = []): GatewayException
    {
        $statusCode = (int) ($status ?? 0);
        $payloadArray = is_array($payload) ? $payload : [];
        $resolvedRequestId = $this->resolveRequestId($payloadArray, $headers, $requestId);
        $gatewayMessage = $this->safeMessage($payloadArray['message'] ?? null);
        $errorCode = $this->resolveErrorCode($payloadArray);
        $effectiveErrorCode = $errorCode ?? $this->errorCodeFromMessage($gatewayMessage);

        return match (true) {
            $statusCode === 401 => new GatewayException(
                errorKey: 'unauthenticated',
                statusCode: 401,
                requestId: $resolvedRequestId,
                message: 'Sesi Anda telah berakhir. Silakan masuk kembali.',
                errorCode: $errorCode,
            ),
            $statusCode === 403 => new GatewayException(
                errorKey: 'forbidden',
                statusCode: 403,
                requestId: $resolvedRequestId,
                message: 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
                errorCode: $effectiveErrorCode,
            ),
            $statusCode === 404 => new GatewayException(
                errorKey: 'not_found',
                statusCode: 404,
                requestId: $resolvedRequestId,
                message: 'Data tidak ditemukan.',
                errorCode: $errorCode,
            ),
            $statusCode === 409 => new GatewayException(
                errorKey: 'conflict',
                statusCode: 409,
                requestId: $resolvedRequestId,
                message: $gatewayMessage ?? 'Terjadi konflik data. Silakan muat ulang atau periksa kembali data Anda.',
                errorCode: $errorCode,
            ),
            $statusCode === 422 => new GatewayException(
                errorKey: 'validation_failed',
                statusCode: 422,
                requestId: $resolvedRequestId,
                fieldErrors: $this->normalizeFieldErrors($payloadArray['errors'] ?? null),
                message: $gatewayMessage ?? 'Data yang dikirim tidak valid.',
                errorCode: $errorCode,
            ),
            $statusCode === 423 => new GatewayException(
                errorKey: 'organization_inactive',
                statusCode: 423,
                requestId: $resolvedRequestId,
                message: 'Akses organisasi telah dihentikan. Hubungi administrator Payment Gateway.',
                errorCode: $errorCode ?? 'organization_inactive',
            ),
            $statusCode === 429 => new GatewayException(
                errorKey: 'rate_limited',
                statusCode: 429,
                requestId: $resolvedRequestId,
                retryAfterSeconds: $this->retryAfter($headers),
                message: 'Terlalu banyak permintaan ke Payment Gateway. Silakan coba lagi beberapa saat lagi.',
                errorCode: $errorCode,
            ),
            $statusCode >= 500 => new GatewayException(
                errorKey: 'gateway_unavailable',
                statusCode: $statusCode,
                requestId: $resolvedRequestId,
                message: 'Layanan Payment Gateway sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.',
                errorCode: $errorCode,
            ),
            $statusCode >= 400 => new GatewayException(
                errorKey: 'gateway_error',
                statusCode: $statusCode,
                requestId: $resolvedRequestId,
                message: 'Permintaan ke Payment Gateway gagal.',
                errorCode: $errorCode,
            ),
            default => $this->transportError($resolvedRequestId),
        };
    }

    public function transportError(?string $requestId = null): GatewayException
    {
        return new GatewayException(
            errorKey: 'gateway_unavailable',
            statusCode: 0,
            requestId: $requestId,
            message: 'Layanan Payment Gateway sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.',
        );
    }

    public function invalidResponse(?string $requestId = null): GatewayException
    {
        return new GatewayException(
            errorKey: 'invalid_response',
            statusCode: 502,
            requestId: $requestId,
            message: 'Respons Payment Gateway tidak dapat diproses.',
        );
    }

    public function configurationError(?string $requestId = null): GatewayException
    {
        return new GatewayException(
            errorKey: 'gateway_configuration',
            statusCode: 0,
            requestId: $requestId,
            message: 'Integrasi Payment Gateway belum dikonfigurasi dengan benar.',
        );
    }

    public function organizationInactiveError(?string $requestId = null): GatewayException
    {
        return new GatewayException(
            errorKey: 'organization_inactive',
            statusCode: 403,
            requestId: $requestId,
            message: 'Akses organisasi telah dihentikan. Hubungi administrator Payment Gateway.',
            errorCode: 'organization_inactive',
        );
    }

    private function errorCodeFromMessage(?string $message): ?string
    {
        if ($message === null) {
            return null;
        }

        $normalized = strtolower($message);

        if (preg_match('/\b(inactive|disabled|suspended|nonaktif)\b/i', $normalized) === 1) {
            return 'organization_inactive';
        }

        return null;
    }

    private function resolveErrorCode(array $payload): ?string
    {
        foreach (['error_code', 'code', 'error', 'reason'] as $key) {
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

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     */
    private function resolveRequestId(array $payload, array $headers, ?string $fallback): ?string
    {
        $payloadId = $payload['request_id'] ?? null;

        if (is_string($payloadId) && trim($payloadId) !== '') {
            return Str::limit(trim($payloadId), 100, '');
        }

        $headerId = $this->headerValue($headers, 'x-request-id');

        if ($headerId !== null && trim($headerId) !== '') {
            return Str::limit(trim($headerId), 100, '');
        }

        return $fallback !== null && trim($fallback) !== '' ? Str::limit(trim($fallback), 100, '') : null;
    }

    private function safeMessage(mixed $message): ?string
    {
        if (! is_string($message)) {
            return null;
        }

        $trimmed = trim(strip_tags($message));

        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, 255, '');
    }

    /**
     * @return array<string, list<string>>
     */
    private function normalizeFieldErrors(mixed $errors): array
    {
        if (! is_array($errors)) {
            return [];
        }

        $normalized = [];
        $fieldCount = 0;

        foreach ($errors as $field => $messages) {
            if (! is_string($field) || $field === '' || $fieldCount >= 50) {
                continue;
            }

            $list = is_array($messages) ? $messages : [$messages];
            $safeMessages = [];

            foreach ($list as $message) {
                if (! is_string($message)) {
                    continue;
                }

                $safe = $this->safeMessage($message);

                if ($safe !== null) {
                    $safeMessages[] = $safe;
                }

                if (count($safeMessages) >= 10) {
                    break;
                }
            }

            if ($safeMessages !== []) {
                $normalized[$field] = $safeMessages;
                $fieldCount++;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private function retryAfter(array $headers): ?int
    {
        $value = $this->headerValue($headers, 'retry-after');

        if ($value === null || ! ctype_digit(trim($value))) {
            return null;
        }

        return (int) trim($value);
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private function headerValue(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) !== $name) {
                continue;
            }

            if (is_array($value)) {
                $first = reset($value);

                return is_string($first) ? $first : null;
            }

            return is_string($value) ? $value : null;
        }

        return null;
    }
}
