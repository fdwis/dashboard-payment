<?php

namespace App\Support;

use App\Services\Support\SensitiveDataRedactor;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GatewayPayload
{
    public function __construct(private readonly SensitiveDataRedactor $redactor) {}

    /**
     * @param  array<mixed>  $payload
     * @return list<array<mixed>>
     */
    public function items(array $payload): array
    {
        $root = $payload;

        if (isset($payload['data']) && is_array($payload['data'])) {
            $root = $payload['data'];
        }

        if (isset($root['data']) && is_array($root['data'])) {
            $root = $root['data'];
        }

        if (! is_array($root)) {
            return [];
        }

        if (array_is_list($root)) {
            return array_values(array_filter($root, 'is_array'));
        }

        foreach (['items', 'rows', 'results', 'records'] as $key) {
            if (isset($root[$key]) && is_array($root[$key]) && array_is_list($root[$key])) {
                return array_values(array_filter($root[$key], 'is_array'));
            }
        }

        return [];
    }

    /**
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    public function record(array $payload): array
    {
        $root = $payload['data'] ?? $payload;

        if (is_array($root) && isset($root['data']) && is_array($root['data']) && ! array_is_list($root['data'])) {
            $root = $root['data'];
        }

        if (is_array($root) && isset($root['item']) && is_array($root['item'])) {
            return $root['item'];
        }

        return is_array($root) && ! array_is_list($root) ? $root : [];
    }

    /**
     * @param  array<mixed>  $payload
     */
    public function paginator(array $payload, Request $request): LengthAwarePaginator
    {
        return $this->paginateItems($this->items($payload), $payload, $request);
    }

    /**
     * @param  list<array<mixed>>  $items
     * @param  array<mixed>  $payload
     */
    public function paginateItems(array $items, array $payload, Request $request): LengthAwarePaginator
    {
        $meta = $this->meta($payload);
        $total = max((int) ($meta['total'] ?? count($items)), count($items));
        $perPage = max(1, (int) ($meta['per_page'] ?? ($items === [] ? 15 : count($items))));
        $currentPage = max(1, (int) ($meta['current_page'] ?? $request->integer('page', 1)));

        return new LengthAwarePaginator(
            array_values($items),
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    /**
     * @param  array<mixed>  $payload
     * @return array<string, mixed>
     */
    public function meta(array $payload): array
    {
        $candidates = [];

        if (isset($payload['meta']) && is_array($payload['meta'])) {
            $candidates[] = $payload['meta'];
        }

        if (isset($payload['data']) && is_array($payload['data']) && isset($payload['data']['meta']) && is_array($payload['data']['meta'])) {
            $candidates[] = $payload['data']['meta'];
        }

        $candidates[] = $payload;

        if (isset($payload['data']) && is_array($payload['data'])) {
            $candidates[] = $payload['data'];
        }

        $meta = [];

        foreach (['current_page', 'last_page', 'per_page', 'total', 'from', 'to'] as $key) {
            foreach ($candidates as $candidate) {
                if (isset($candidate[$key]) && is_numeric($candidate[$key])) {
                    $meta[$key] = (int) $candidate[$key];
                    break;
                }
            }
        }

        return $meta;
    }

    /**
     * @param  array<mixed>  $payload
     * @param  list<string>  $keys
     */
    public function secret(array $payload, array $keys = ['client_secret', 'signing_secret', 'signing_key', 'secret', 'plain_secret']): ?string
    {
        $search = function (mixed $node, int $depth = 0) use (&$search, $keys): ?string {
            if (! is_array($node) || $depth > 5) {
                return null;
            }

            foreach ($keys as $key) {
                if (isset($node[$key]) && is_string($node[$key]) && trim($node[$key]) !== '') {
                    return trim($node[$key]);
                }
            }

            foreach ($node as $value) {
                if (is_array($value)) {
                    $found = $search($value, $depth + 1);

                    if ($found !== null) {
                        return $found;
                    }
                }
            }

            return null;
        };

        return $search($payload);
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $keys
     */
    public function pick(array $data, array $keys, mixed $default = null): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return $default;
    }

    public function redact(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redactor->redact($value);
        }

        if (is_string($value)) {
            return $this->redactor->redact(['value' => $value])['value'];
        }

        return $value;
    }
}
