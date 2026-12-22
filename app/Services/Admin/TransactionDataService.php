<?php

namespace App\Services\Admin;

use App\Models\User;
use InvalidArgumentException;

class TransactionDataService
{
    /**
     * @var list<string>
     */
    public const RESOURCES = ['tagihans', 'pembayarans', 'transactions', 'logs'];

    public function __construct(private readonly AdminGatewayService $gateway) {}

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

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/transactions/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function findLog(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/logs/'.rawurlencode((string) $id))->data ?? [];
    }
}
