<?php

test('dashboard config exposes security and auth defaults', function () {
    expect(config('dashboard.migrations.table'))->toBe('dashboard_migrations');
    expect(config('dashboard.session.idle_timeout_minutes'))->toBe(30);
    expect(config('dashboard.session.absolute_timeout_minutes'))->toBe(480);
    expect(config('dashboard.mfa.otp_length'))->toBe(6);
    expect(config('dashboard.mfa.otp_ttl_minutes'))->toBe(5);
    expect(config('dashboard.mfa.max_attempts'))->toBe(5);
    expect(config('dashboard.mfa.resend_cooldown_seconds'))->toBe(60);
    expect(config('dashboard.password.min_length'))->toBe(8);
    expect(config('dashboard.password.max_length'))->toBe(255);
    expect(config('dashboard.mail.queue'))->toBe('dashboard-mail');
});

test('dashboard config root user ids parse valid list and fail closed on invalid input', function () {
    $original = [
        'env' => getenv('DASHBOARD_ROOT_USER_IDS'),
        'env_array' => $_ENV['DASHBOARD_ROOT_USER_IDS'] ?? null,
        'server' => $_SERVER['DASHBOARD_ROOT_USER_IDS'] ?? null,
    ];

    try {
        putenv('DASHBOARD_ROOT_USER_IDS=1, 2,2');
        $_ENV['DASHBOARD_ROOT_USER_IDS'] = '1, 2,2';
        $_SERVER['DASHBOARD_ROOT_USER_IDS'] = '1, 2,2';

        $config = require config_path('dashboard.php');
        expect($config['root_user_ids'])->toBe([1, 2]);

        putenv('DASHBOARD_ROOT_USER_IDS=1,not-a-number');
        $_ENV['DASHBOARD_ROOT_USER_IDS'] = '1,not-a-number';
        $_SERVER['DASHBOARD_ROOT_USER_IDS'] = '1,not-a-number';

        $config = require config_path('dashboard.php');
        expect($config['root_user_ids'])->toBe([]);

        putenv('DASHBOARD_ROOT_USER_IDS=');
        $_ENV['DASHBOARD_ROOT_USER_IDS'] = '';
        $_SERVER['DASHBOARD_ROOT_USER_IDS'] = '';

        $config = require config_path('dashboard.php');
        expect($config['root_user_ids'])->toBe([]);
    } finally {
        if ($original['env'] === false) {
            putenv('DASHBOARD_ROOT_USER_IDS');
        } else {
            putenv('DASHBOARD_ROOT_USER_IDS='.$original['env']);
        }

        if ($original['env_array'] === null) {
            unset($_ENV['DASHBOARD_ROOT_USER_IDS']);
        } else {
            $_ENV['DASHBOARD_ROOT_USER_IDS'] = $original['env_array'];
        }

        if ($original['server'] === null) {
            unset($_SERVER['DASHBOARD_ROOT_USER_IDS']);
        } else {
            $_SERVER['DASHBOARD_ROOT_USER_IDS'] = $original['server'];
        }
    }
});

test('gateway config exposes assertion defaults without secret material', function () {
    expect(config('gateway.assertion.issuer'))->toBe('dashboard-payment');
    expect(config('gateway.assertion.audience'))->toBe('payment-gateway');
    expect(config('gateway.assertion.ttl_seconds'))->toBeGreaterThanOrEqual(1);
    expect(config('gateway.assertion.ttl_seconds'))->toBeLessThanOrEqual(60);
    expect(config('gateway.assertion.private_keys'))->toBeArray();
    expect(config('gateway.timeout'))->toBeInt();
    expect(config('gateway.connect_timeout'))->toBeInt();
});

test('env example contains required dashboard variables and no real private key', function () {
    $contents = file_get_contents(base_path('.env.example'));

    expect($contents)->toContain('PAYMENT_GATEWAY_BASE_URL=');
    expect($contents)->toContain('DASHBOARD_ASSERTION_ACTIVE_KID=');
    expect($contents)->toContain('DASHBOARD_ASSERTION_PRIVATE_KEYS=');
    expect($contents)->toContain('DASHBOARD_ASSERTION_ISSUER=');
    expect($contents)->toContain('DASHBOARD_ASSERTION_AUDIENCE=');
    expect($contents)->toContain('DASHBOARD_ROOT_USER_IDS=');
    expect($contents)->toContain('DB_DATABASE=payment_gateway');
    expect($contents)->toContain('SESSION_DRIVER=database');
    expect($contents)->toContain('SESSION_COOKIE=payment_dashboard_session');
    expect($contents)->toContain('CACHE_PREFIX=payment_dashboard_');
    expect($contents)->not->toContain('BEGIN PRIVATE KEY');
    expect($contents)->not->toContain('BEGIN RSA PRIVATE KEY');
});
