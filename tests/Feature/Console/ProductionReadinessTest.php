<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function configureReadyProductionEnvironment(User $root): void
{
    GatewayKeys::configure([
        'gateway.base_url' => 'https://gateway.test',
        'gateway.assertion.ttl_seconds' => 60,
    ]);

    config([
        'app.env' => 'production',
        'app.debug' => false,
        'app.url' => 'https://dashboard.test',
        'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        'session.driver' => 'database',
        'session.cookie' => 'payment_dashboard_session',
        'session.secure' => true,
        'session.table' => 'sessions',
        'cache.default' => 'database',
        'cache.stores.database.table' => 'cache',
        'cache.prefix' => 'payment_dashboard_',
        'queue.default' => 'redis',
        'queue.connections.redis.driver' => 'redis',
        'dashboard.mail.queue' => 'dashboard-mail',
        'queue.dashboard_mail.queue' => 'dashboard-mail',
        'mail.default' => 'smtp',
        'mail.from.address' => 'noreply@dashboard.test',
        'gateway.assertion.issuer' => 'dashboard-payment',
        'gateway.assertion.audience' => 'payment-gateway',
        'gateway.retry.get_attempts' => 2,
        'gateway.retry.delay_ms' => 100,
        'dashboard.root_user_ids' => [$root->id],
    ]);
}

test('production readiness command passes with complete safe production configuration', function () {
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $root = User::factory()->internalSuperAdmin()->create();
    configureReadyProductionEnvironment($root);

    $exitCode = Artisan::call('dashboard:production-check');
    $output = Artisan::output();

    expect($exitCode)->toBe(0);
    expect($output)->toContain('[PASS] APP_ENV production');
    expect($output)->toContain('[PASS] APP_DEBUG false');
    expect($output)->toContain('[PASS] APP_URL HTTPS');
    expect($output)->toContain('[PASS] Session database');
    expect($output)->toContain('[PASS] Session cookie secure');
    expect($output)->toContain('[PASS] Cache database');
    expect($output)->toContain('[PASS] Queue email dashboard-mail');
    expect($output)->toContain('[PASS] Mailer production');
    expect($output)->toContain('[PASS] Assertion private key valid');
    expect($output)->toContain('[PASS] DASHBOARD_ROOT_USER_IDS nonempty');
    expect($output)->toContain('[PASS] Root user aktif ditemukan');
    expect($output)->toContain('[PASS] Tabel users tersedia');
    expect($output)->toContain('[PASS] Tabel mfa_challenges tersedia');
    expect($output)->toContain('0 failed.');
    expect($output)->not->toContain('PRIVATE KEY');
    expect($output)->not->toContain('BEGIN');
    expect($output)->not->toContain(GatewayKeys::pair()['private']);
});

test('production readiness command fails fast for unsafe production configuration', function () {
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $root = User::factory()->internalSuperAdmin()->create();
    configureReadyProductionEnvironment($root);

    config([
        'app.env' => 'local',
        'app.debug' => true,
        'app.url' => 'http://localhost',
        'session.driver' => 'array',
        'session.secure' => false,
        'cache.default' => 'array',
        'queue.default' => 'sync',
        'mail.default' => 'log',
        'mail.from.address' => 'hello@example.com',
        'gateway.base_url' => 'http://gateway.test',
        'gateway.assertion.active_kid' => 'missing-kid',
        'gateway.assertion.private_keys' => [],
        'dashboard.root_user_ids' => [],
        'dashboard.mail.queue' => 'default',
        'queue.dashboard_mail.queue' => 'dashboard-mail',
    ]);

    $exitCode = Artisan::call('dashboard:production-check');
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('[FAIL] APP_ENV production');
    expect($output)->toContain('[FAIL] APP_DEBUG false');
    expect($output)->toContain('[FAIL] APP_URL HTTPS');
    expect($output)->toContain('[FAIL] Session database');
    expect($output)->toContain('[FAIL] Session cookie secure');
    expect($output)->toContain('[FAIL] Cache database');
    expect($output)->toContain('[FAIL] Queue connection production');
    expect($output)->toContain('[FAIL] Mailer production');
    expect($output)->toContain('[FAIL] Gateway base URL HTTPS');
    expect($output)->toContain('[FAIL] Assertion active kid tersedia');
    expect($output)->toContain('[FAIL] DASHBOARD_ROOT_USER_IDS nonempty');
    expect($output)->toContain('failed.');
    expect($output)->not->toContain('PRIVATE KEY');
});

test('production readiness command reports missing required tables safely', function () {
    $this->artisan('migrate', ['--force' => true])->assertSuccessful();

    $root = User::factory()->internalSuperAdmin()->create();
    configureReadyProductionEnvironment($root);

    Schema::drop('mfa_challenges');

    $exitCode = Artisan::call('dashboard:production-check');
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('[PASS] Database dapat dijangkau');
    expect($output)->toContain('[FAIL] Tabel mfa_challenges tersedia');
    expect($output)->not->toContain('PRIVATE KEY');
    expect($output)->not->toContain('SQLSTATE');
});
