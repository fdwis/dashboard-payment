<?php

namespace App\Services\Gateway;

class GatewayResponse
{
    /**
     * @param  array<mixed>|null  $data
     * @param  array<string, mixed>  $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly ?array $data = null,
        public readonly ?string $requestId = null,
        public readonly array $headers = [],
    ) {}

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
