<?php

function dashboardSandboxEnvKeys(): array
{
    return [
        'SANDBOX_BANNER_ENABLED',
        'SANDBOX_PORTAL_URL',
        'SANDBOX_BACKCHANNEL_ENABLED',
        'SANDBOX_BRIDGE_ISSUER',
        'SANDBOX_BACKCHANNEL_AUDIENCE',
        'SANDBOX_BRIDGE_ACTIVE_KID',
        'SANDBOX_BRIDGE_PRIVATE_KEYS',
        'SSO_BRIDGE_PUBLIC_KEYS',
        'SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS',
        'SANDBOX_SERVICE_ASSERTION_ISSUER',
        'SANDBOX_SERVICE_ASSERTION_AUDIENCE',
        'SANDBOX_SERVICE_ACTIVE_KID',
        'SANDBOX_SERVICE_PRIVATE_KEYS',
        'SANDBOX_STATUS_ENDPOINT',
    ];
}

function dashboardSandboxClearEnv(): void
{
    foreach (dashboardSandboxEnvKeys() as $key) {
        unset($_ENV[$key], $_SERVER[$key]);
        putenv($key);
    }
}

function dashboardSandboxSetEnv(string $key, string $value): void
{
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}

function dashboardSandboxLoadConfig(): array
{
    return require config_path('sandbox_environment.php');
}

beforeEach(function (): void {
    dashboardSandboxClearEnv();
});

afterEach(function (): void {
    dashboardSandboxClearEnv();
});

test('sandbox environment config defaults are safe and separate from e2e sandbox config', function (): void {
    $config = dashboardSandboxLoadConfig();

    expect($config['environment'])->toBe([
        'name' => 'testing',
        'is_sandbox' => false,
    ])
        ->and($config['banner'])->toBe(['enabled' => false])
        ->and($config['portal_url'])->toBeNull()
        ->and($config['status_endpoint'])->toBe('/api/portal/sandbox/status')
        ->and($config['backchannel'])->toBe(['enabled' => false])
        ->and($config['bridge'])->toBe([
            'issuer' => null,
            'audience' => 'sandbox-dashboard-internal',
            'active_kid' => null,
            'private_keys' => [],
            'public_keys' => [],
            'timeout_seconds' => 2,
        ])
        ->and($config['service_assertion'])->toBe([
            'issuer' => 'sandbox-dashboard',
            'audience' => 'sandbox-gateway-internal',
            'active_kid' => null,
            'private_keys' => [],
        ])
        ->and(config('dashboard.sandbox.enabled'))->toBeFalse()
        ->and(config('dashboard.sandbox.invalid_notify_url'))->toBe('http://127.0.0.1/notify');
});

test('sandbox environment config reads overrides and key maps', function (): void {
    dashboardSandboxSetEnv('SANDBOX_BANNER_ENABLED', 'true');
    dashboardSandboxSetEnv('SANDBOX_PORTAL_URL', 'https://sandbox-pay.example');
    dashboardSandboxSetEnv('SANDBOX_BACKCHANNEL_ENABLED', 'true');
    dashboardSandboxSetEnv('SANDBOX_BRIDGE_ISSUER', 'https://pay.example');
    dashboardSandboxSetEnv('SANDBOX_BACKCHANNEL_AUDIENCE', 'custom-audience');
    dashboardSandboxSetEnv('SANDBOX_BRIDGE_ACTIVE_KID', 'bridge-kid-1');
    dashboardSandboxSetEnv('SANDBOX_BRIDGE_PRIVATE_KEYS', '{"bridge-kid-1":"private-key-1"}');
    dashboardSandboxSetEnv('SSO_BRIDGE_PUBLIC_KEYS', '{"bridge-kid-1":"public-key-1","bridge-kid-2":"public-key-2"}');
    dashboardSandboxSetEnv('SANDBOX_BACKCHANNEL_TIMEOUT_SECONDS', '5');
    dashboardSandboxSetEnv('SANDBOX_SERVICE_ASSERTION_ISSUER', 'custom-service-issuer');
    dashboardSandboxSetEnv('SANDBOX_SERVICE_ASSERTION_AUDIENCE', 'custom-service-audience');
    dashboardSandboxSetEnv('SANDBOX_SERVICE_ACTIVE_KID', 'service-kid-1');
    dashboardSandboxSetEnv('SANDBOX_SERVICE_PRIVATE_KEYS', json_encode(['service-kid-1' => "line1\nline2"], JSON_THROW_ON_ERROR));
    dashboardSandboxSetEnv('SANDBOX_STATUS_ENDPOINT', '/custom/sandbox/status');

    $config = dashboardSandboxLoadConfig();

    expect($config['banner'])->toBe(['enabled' => true])
        ->and($config['portal_url'])->toBe('https://sandbox-pay.example')
        ->and($config['status_endpoint'])->toBe('/custom/sandbox/status')
        ->and($config['backchannel'])->toBe(['enabled' => true])
        ->and($config['bridge'])->toBe([
            'issuer' => 'https://pay.example',
            'audience' => 'custom-audience',
            'active_kid' => 'bridge-kid-1',
            'private_keys' => ['bridge-kid-1' => 'private-key-1'],
            'public_keys' => [
                'bridge-kid-1' => 'public-key-1',
                'bridge-kid-2' => 'public-key-2',
            ],
            'timeout_seconds' => 5,
        ])
        ->and($config['service_assertion'])->toBe([
            'issuer' => 'custom-service-issuer',
            'audience' => 'custom-service-audience',
            'active_kid' => 'service-kid-1',
            'private_keys' => ['service-kid-1' => "line1\nline2"],
        ]);
});

test('sandbox environment config marks sandbox app environment', function (): void {
    $original = [
        'env' => getenv('APP_ENV'),
        'env_array' => $_ENV['APP_ENV'] ?? null,
        'server' => $_SERVER['APP_ENV'] ?? null,
    ];

    try {
        dashboardSandboxSetEnv('APP_ENV', 'sandbox');

        $config = dashboardSandboxLoadConfig();

        expect($config['environment'])->toBe([
            'name' => 'sandbox',
            'is_sandbox' => true,
        ]);
    } finally {
        if ($original['env'] === false) {
            putenv('APP_ENV');
        } else {
            putenv('APP_ENV='.$original['env']);
        }

        if ($original['env_array'] === null) {
            unset($_ENV['APP_ENV']);
        } else {
            $_ENV['APP_ENV'] = $original['env_array'];
        }

        if ($original['server'] === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $original['server'];
        }
    }
});

test('sandbox environment key maps fail closed for invalid non-object JSON', function (string $value): void {
    dashboardSandboxSetEnv('SANDBOX_BRIDGE_PRIVATE_KEYS', $value);
    dashboardSandboxSetEnv('SSO_BRIDGE_PUBLIC_KEYS', $value);
    dashboardSandboxSetEnv('SANDBOX_SERVICE_PRIVATE_KEYS', $value);

    $config = dashboardSandboxLoadConfig();

    expect($config['bridge']['private_keys'])->toBe([])
        ->and($config['bridge']['public_keys'])->toBe([])
        ->and($config['service_assertion']['private_keys'])->toBe([]);
})->with([
    'empty' => '',
    'malformed' => '{invalid',
    'json list' => '["key"]',
    'list of objects' => '[{"kid":"key"}]',
    'scalar string' => '"key"',
    'scalar number' => '123',
    'null' => 'null',
    'boolean' => 'true',
]);

test('env example contains sandbox environment variables and no private key material', function (): void {
    $contents = file_get_contents(base_path('.env.example'));

    expect($contents)->toContain('# --- Sandbox Environment (Dashboard Payment) ---')
        ->and($contents)->toContain('SANDBOX_BANNER_ENABLED=false')
        ->and($contents)->toContain('SANDBOX_PORTAL_URL=')
        ->and($contents)->toContain('SANDBOX_BACKCHANNEL_ENABLED=false')
        ->and($contents)->toContain('SANDBOX_BRIDGE_ACTIVE_KID=')
        ->and($contents)->toContain('SANDBOX_BRIDGE_PRIVATE_KEYS={}')
        ->and($contents)->toContain('SSO_BRIDGE_PUBLIC_KEYS={}')
        ->and($contents)->toContain('SANDBOX_SERVICE_ASSERTION_ISSUER=sandbox-dashboard')
        ->and($contents)->toContain('SANDBOX_SERVICE_ASSERTION_AUDIENCE=sandbox-gateway-internal')
        ->and($contents)->toContain('SANDBOX_SERVICE_ACTIVE_KID=')
        ->and($contents)->toContain('SANDBOX_SERVICE_PRIVATE_KEYS={}')
        ->and($contents)->toContain('SANDBOX_STATUS_ENDPOINT=/api/portal/sandbox/status')
        ->and($contents)->toContain('# APP_URL=https://sandbox-pay.umj.ac.id')
        ->and($contents)->toContain('# PAYMENT_GATEWAY_BASE_URL=https://api-pay-dev.umj.ac.id')
        ->and($contents)->toContain('DASHBOARD_SANDBOX_E2E=false')
        ->and($contents)->not->toContain('BEGIN PRIVATE KEY')
        ->and($contents)->not->toContain('BEGIN RSA PRIVATE KEY');
});
