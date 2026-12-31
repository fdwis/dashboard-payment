<?php

use App\Models\SandboxHandoffCode;
use App\Models\User;
use App\Services\Auth\AuthRateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'session.cookie' => 'sandbox_payment_dashboard_session',
        'session.domain' => null,
        'session.secure' => true,
        'session.http_only' => true,
        'session.same_site' => 'lax',
    ]);

    $this->app['env'] = 'sandbox';
    app(AuthRateLimiter::class)->clear('handoff', '127.0.0.1');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array{code: string, handoff: SandboxHandoffCode}
 */
function createSandboxHandoffExchangeCodeForTest(User $user, array $overrides = []): array
{
    $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

    $handoff = SandboxHandoffCode::query()->create(array_merge([
        'code_hash' => hash('sha256', $code),
        'production_user_id' => 123,
        'sandbox_user_id' => $user->id,
        'production_request_id' => (string) Str::uuid(),
        'expires_at' => now()->addSeconds(60),
        'consumed_at' => null,
    ], $overrides));

    return ['code' => $code, 'handoff' => $handoff];
}

test('exchanges a valid handoff code into a sandbox session and redirects to the portal dashboard', function (): void {
    $user = User::factory()->externalOwner(12)->create([
        'email' => 'handoff-exchange@example.test',
    ]);
    $fixture = createSandboxHandoffExchangeCodeForTest($user);

    config([
        'session.domain' => '.umj.ac.id',
        'session.secure' => false,
        'session.http_only' => false,
        'session.same_site' => 'none',
    ]);

    $response = $this->post('https://localhost/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/portal/dashboard')
        ->assertCookieMissing(auth()->guard('web')->getRecallerName());

    $this->assertAuthenticatedAs($user);

    expect(session('auth.full_login_at'))->not->toBeNull()
        ->and(session('auth.last_activity_at'))->not->toBeNull()
        ->and(session('auth.mfa_pending'))->toBeNull()
        ->and($fixture['handoff']->fresh()->consumed_at)->not->toBeNull();

    $cacheControl = (string) $response->headers->get('Cache-Control');

    expect($cacheControl)
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('private')
        ->and((string) $response->headers->get('Pragma'))->toBe('no-cache')
        ->and((string) $response->headers->get('Referrer-Policy'))->toBe('no-referrer');

    $cookie = $response->getCookie('sandbox_payment_dashboard_session', false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->getDomain())->toBeNull()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax');
});

test('sets the sandbox session cookie secure flag from the request scheme or secure cookie config', function (bool $https, bool $secureConfig, bool $expectedSecure): void {
    $user = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user);

    config(['session.secure' => $secureConfig]);

    $response = $this->post($https ? 'https://localhost/auth/handoff' : '/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/portal/dashboard');

    $cookie = $response->getCookie('sandbox_payment_dashboard_session', false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->isSecure())->toBe($expectedSecure);
})->with([
    'plain http with secure cookies disabled' => [false, false, false],
    'plain http with secure cookies enabled' => [false, true, true],
    'https with secure cookies disabled' => [true, false, true],
]);

test('rejects a consumed handoff code with a generic login redirect', function (): void {
    $user = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user, [
        'consumed_at' => now()->subSecond(),
    ]);

    $response = $this->post('/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/login')
        ->assertSessionHas('error', 'Kode handoff tidak valid atau sudah kedaluwarsa. Silakan masuk kembali.');

    $this->assertGuest();
    expect($fixture['handoff']->fresh()->consumed_at)->not->toBeNull();
});

test('rejects an expired handoff code without consuming it', function (): void {
    $user = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user, [
        'expires_at' => now()->subSecond(),
    ]);

    $response = $this->post('/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/login')
        ->assertSessionHas('error');

    $this->assertGuest();
    expect($fixture['handoff']->fresh()->consumed_at)->toBeNull();
});

test('rejects unknown and malformed handoff codes with a generic login redirect', function (array $payload): void {
    $response = $this->post('/auth/handoff', $payload);

    $response->assertRedirect('/login')
        ->assertSessionHas('error');

    $this->assertGuest();
})->with([
    'unknown code' => [['code' => 'unknown-handoff-code']],
    'missing code' => [[]],
    'array code' => [['code' => ['not-a-string']]],
    'empty code' => [['code' => '   ']],
]);

test('rejects an inactive sandbox user without consuming the handoff code', function (): void {
    $user = User::factory()->externalOwner(12)->inactive()->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user);

    $response = $this->post('/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/login')
        ->assertSessionHas('error');

    $this->assertGuest();
    expect($fixture['handoff']->fresh()->consumed_at)->toBeNull();
});

test('handoff codes are one-time use on subsequent requests', function (): void {
    $user = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user);

    $this->post('/auth/handoff', ['code' => $fixture['code']])
        ->assertRedirect('/portal/dashboard');
    $this->assertAuthenticatedAs($user);

    auth()->guard('web')->logout();
    $this->flushSession();
    $this->assertGuest();

    $this->post('/auth/handoff', ['code' => $fixture['code']])
        ->assertRedirect('/login')
        ->assertSessionHas('error');

    $this->assertGuest();
    expect($fixture['handoff']->fresh()->consumed_at)->not->toBeNull();
});

test('keeps the sandbox session cookie separate from an existing production session', function (): void {
    $productionUser = User::factory()->externalOwner(99)->create();
    $sandboxUser = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($sandboxUser);

    DB::table('sessions')->insert([
        'id' => 'production-session-id',
        'user_id' => $productionUser->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'production-browser',
        'payload' => base64_encode(serialize([])),
        'last_activity' => now()->timestamp,
    ]);

    config([
        'session.cookie' => 'sandbox_payment_dashboard_session',
        'session.domain' => '.umj.ac.id',
        'session.secure' => false,
        'session.http_only' => false,
    ]);

    $response = $this->post('https://localhost/auth/handoff', ['code' => $fixture['code']]);

    $response->assertRedirect('/portal/dashboard')
        ->assertCookieMissing('payment_dashboard_session');

    $cookie = $response->getCookie('sandbox_payment_dashboard_session', false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->getDomain())->toBeNull()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'production-session-id')->value('user_id'))->toBe($productionUser->id);
});

test('rate limits handoff exchanges per ip address and keeps no-store headers on 429 responses', function (): void {
    config([
        'dashboard.rate_limits.handoff.attempts' => 2,
        'dashboard.rate_limits.handoff.decay_seconds' => 60,
    ]);

    $ip = '203.0.113.10';

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/auth/handoff', ['code' => 'wrong-code'])
            ->assertRedirect('/login');
    }

    $limited = $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post('/auth/handoff', ['code' => 'wrong-code']);

    $limited->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertSee('Terlalu banyak percobaan');

    expect((string) $limited->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $limited->headers->get('Referrer-Policy'))->toBe('no-referrer');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
        ->post('/auth/handoff', ['code' => 'wrong-code'])
        ->assertRedirect('/login');
});

test('returns 404 outside sandbox and testing environments without consuming the code', function (string $environment): void {
    $user = User::factory()->externalOwner(12)->create();
    $fixture = createSandboxHandoffExchangeCodeForTest($user);

    $this->app['env'] = $environment;
    config([
        'app.env' => $environment,
        'sandbox_environment.environment.name' => $environment,
        'sandbox_environment.environment.is_sandbox' => false,
    ]);

    $this->post('/auth/handoff', ['code' => $fixture['code']])
        ->assertNotFound();

    $this->assertGuest();
    expect($fixture['handoff']->fresh()->consumed_at)->toBeNull();
})->with(['production', 'local', 'staging']);

test('defaults sandbox session cookies to a unique host-only secure cookie name', function (): void {
    $original = [
        'env' => getenv('APP_ENV'),
        'env_array' => $_ENV['APP_ENV'] ?? null,
        'server' => $_SERVER['APP_ENV'] ?? null,
    ];

    try {
        putenv('APP_ENV=sandbox');
        $_ENV['APP_ENV'] = 'sandbox';
        $_SERVER['APP_ENV'] = 'sandbox';
        unset($_ENV['SESSION_COOKIE'], $_SERVER['SESSION_COOKIE'], $_ENV['SESSION_DOMAIN'], $_SERVER['SESSION_DOMAIN'], $_ENV['SESSION_SECURE_COOKIE'], $_SERVER['SESSION_SECURE_COOKIE']);
        putenv('SESSION_COOKIE');
        putenv('SESSION_DOMAIN');
        putenv('SESSION_SECURE_COOKIE');

        $config = require config_path('session.php');

        expect($config['cookie'])->toBe('sandbox_payment_dashboard_session')
            ->and($config['domain'])->toBeNull()
            ->and($config['secure'])->toBeTrue()
            ->and($config['http_only'])->toBeTrue();
    } finally {
        foreach (['APP_ENV' => $original['env'], 'SESSION_COOKIE' => false, 'SESSION_DOMAIN' => false, 'SESSION_SECURE_COOKIE' => false] as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key.'='.$value);
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
});
