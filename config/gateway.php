<?php

$parsePrivateKeys = static function (?string $value): array {
    if (! is_string($value) || trim($value) === '') {
        return [];
    }

    $decoded = json_decode($value, true);

    if (! is_array($decoded)) {
        return [];
    }

    $keys = [];

    foreach ($decoded as $kid => $privateKey) {
        if (! is_string($kid) || $kid === '' || ! is_string($privateKey) || trim($privateKey) === '') {
            continue;
        }

        $keys[$kid] = $privateKey;
    }

    return $keys;
};

return [
    'base_url' => rtrim((string) env('PAYMENT_GATEWAY_BASE_URL', ''), '/'),

    'timeout' => (int) env('PAYMENT_GATEWAY_TIMEOUT', 15),

    'connect_timeout' => (int) env('PAYMENT_GATEWAY_CONNECT_TIMEOUT', 5),

    'retry' => [
        'get_attempts' => max(1, (int) env('PAYMENT_GATEWAY_GET_ATTEMPTS', 2)),
        'delay_ms' => max(0, (int) env('PAYMENT_GATEWAY_RETRY_DELAY_MS', 100)),
    ],

    'assertion' => [
        'active_kid' => env('DASHBOARD_ASSERTION_ACTIVE_KID'),
        'private_keys' => $parsePrivateKeys(env('DASHBOARD_ASSERTION_PRIVATE_KEYS')),
        'issuer' => env('DASHBOARD_ASSERTION_ISSUER', 'dashboard-payment'),
        'audience' => env('DASHBOARD_ASSERTION_AUDIENCE', 'payment-gateway'),
        'ttl_seconds' => min(60, max(1, (int) env('DASHBOARD_ASSERTION_TTL_SECONDS', 60))),
    ],
];
