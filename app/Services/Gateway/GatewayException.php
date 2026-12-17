<?php

namespace App\Services\Gateway;

use RuntimeException;

class GatewayException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $fieldErrors
     */
    public function __construct(
        public readonly string $errorKey,
        public readonly int $statusCode = 0,
        public readonly ?string $requestId = null,
        public readonly array $fieldErrors = [],
        public readonly ?int $retryAfterSeconds = null,
        string $message = '',
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message !== '' ? $message : 'Permintaan ke Payment Gateway gagal.', $statusCode);
    }

    public function isUnauthenticated(): bool
    {
        return $this->statusCode === 401;
    }

    public function isForbidden(): bool
    {
        return $this->statusCode === 403;
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }

    public function isConflict(): bool
    {
        return $this->statusCode === 409;
    }

    public function isValidationFailed(): bool
    {
        return $this->statusCode === 422;
    }

    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }

    public function isUnavailable(): bool
    {
        return $this->statusCode === 0 || $this->statusCode >= 500;
    }

    public function isOrganizationInactive(): bool
    {
        if (! in_array($this->statusCode, [403, 423], true)) {
            return false;
        }

        $code = strtolower((string) ($this->errorCode ?? ''));

        if (in_array($code, [
            'organization_inactive',
            'organization_disabled',
            'organization_suspended',
            'organization_revoked',
        ], true)) {
            return true;
        }

        $message = strtolower($this->getMessage());

        return str_contains($message, 'nonaktif')
            || str_contains($message, 'inactive')
            || str_contains($message, 'disabled')
            || str_contains($message, 'suspended');
    }
}
