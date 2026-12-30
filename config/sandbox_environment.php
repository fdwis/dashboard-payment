<?php

$decodeKeyMap = static function (?string $value): array {
    if (! is_string($value) || trim($value) === '') {
        return [];
    }

    $decoded = json_decode($value, true);

    if (! is_array($decoded) || array_is_list($decoded)) {
        return [];
    }

    return $decoded;
};

$appEnvironment = (string) env('APP_ENV', 'production');

return [
    'environment' => [
        'name' => $appEnvironment,
        'is_sandbox' => $appEnvironment === 'sandbox',
    ],

    'banner' => [
        'enabled' => (bool) env('SANDBOX_BANNER_ENABLED', false),
    ],

    'portal_url' => env('SANDBOX_PORTAL_URL'),

    'status_endpoint' => env('SANDBOX_STATUS_ENDPOINT', '/api/portal/sandbox/status'),

    'backchannel' => [
        'enabled' => (bool) env('SANDBOX_BACKCHANNEL_ENABLED', false),
    ],

    'bridge' => [
        'issuer' => env('SANDBOX_BRIDGE_ISSUER'),
        'audience' => env('SANDBOX_BACKCHANNEL_AUDIENCE', 'sandbox-dashboard-internal'),
        'active_kid' => env('SANDBOX_BRIDGE_ACTIVE_KID'),
        'private_keys' => $decodeKeyMap(env('SANDBOX_BRIDGE_PRIVATE_KEYS', '{}')),
        'public_keys' => $decodeKeyMap(env('SSO_BRIDGE_PUBLIC_KEYS', '{}')),
        'timeout_seconds' => (int) env('SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS', 2),
    ],

    'service_assertion' => [
        'issuer' => env('SANDBOX_SERVICE_ASSERTION_ISSUER', 'sandbox-dashboard'),
        'audience' => env('SANDBOX_SERVICE_ASSERTION_AUDIENCE', 'sandbox-gateway-internal'),
        'active_kid' => env('SANDBOX_SERVICE_ACTIVE_KID'),
        'private_keys' => $decodeKeyMap(env('SANDBOX_SERVICE_PRIVATE_KEYS', '{}')),
    ],
];
