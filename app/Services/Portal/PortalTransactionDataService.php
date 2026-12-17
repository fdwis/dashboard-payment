<?php

namespace App\Services\Portal;

use App\Models\User;
use InvalidArgumentException;

class PortalTransactionDataService
{
    /**
     * @var list<string>
     */
    public const RESOURCES = ['tagihans', 'pembayarans', 'transactions', 'logs'];

    public function __construct(private readonly PortalGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, string $resource, array $filters = []): array
    {
        if (! in_array($resource, self::RESOURCES, true)) {
            throw new InvalidArgumentException('Resource data tidak valid.');
        }

        return $this->gateway->get($actor, '/'.$resource, $filters)->data ?? [];
    }
}
