<?php

use App\Jobs\SendSandboxSsoEvent;
use App\Models\SsoOutboxEvent;
use App\Models\User;
use App\Services\Sandbox\SandboxOutboxDispatcher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    $pair = GatewayKeys::pair();

    GatewayKeys::configure();

    config([
        'sandbox_environment.environment.name' => 'testing',
        'sandbox_environment.environment.is_sandbox' => false,
        'sandbox_environment.backchannel.enabled' => true,
        'sandbox_environment.portal_url' => 'https://sandbox-portal.example',
        'sandbox_environment.bridge.issuer' => 'https://portal-production.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
        'sandbox_environment.bridge.timeout_seconds' => 2,
    ]);

    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function sandboxOutboxDashboardFullLoginSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createSandboxOutboxDashboardEventForTest(User $user, array $overrides = []): SsoOutboxEvent
{
    return SsoOutboxEvent::query()->create(array_merge([
        'event_id' => (string) Str::uuid(),
        'type' => 'user.logout',
        'production_user_id' => $user->id,
        'source' => 'dashboard',
        'payload' => [],
        'status' => 'pending',
        'attempts' => 0,
        'available_at' => now(),
    ], $overrides));
}

function sandboxOutboxDashboardAssertionHeader(ClientRequest $request): ?string
{
    $header = $request->header('X-Sandbox-Bridge-Assertion');

    if (is_array($header)) {
        return $header[0] ?? null;
    }

    return is_string($header) ? $header : null;
}

test('password change writes an encrypted user.password_changed outbox event in the same transaction and dispatches the dashboard job', function (): void {
    Queue::fake();
    $user = User::factory()->internalAdmin()->create([
        'password' => 'old-password',
        'remember_token' => 'remember-token',
    ]);

    $this->actingAs($user)
        ->withSession(sandboxOutboxDashboardFullLoginSession())
        ->put('/account/password', [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHas('status', 'Password berhasil diperbarui. Sesi lain telah dikeluarkan.');

    $fresh = $user->fresh();
    $newHash = (string) $fresh->getRawOriginal('password');

    expect(Hash::check('new-password-123', $newHash))->toBeTrue()
        ->and($fresh->remember_token)->toBeNull();

    $event = SsoOutboxEvent::query()
        ->where('production_user_id', $user->id)
        ->where('type', 'user.password_changed')
        ->firstOrFail();

    expect($event->source)->toBe('dashboard')
        ->and($event->status)->toBe('pending')
        ->and($event->attempts)->toBe(0)
        ->and(Str::isUuid($event->event_id))->toBeTrue()
        ->and($event->available_at)->not->toBeNull()
        ->and($event->payload)->toBe(['password_hash' => $newHash])
        ->and(DB::table('sso_outbox_events')->where('id', $event->id)->value('payload'))->not->toContain($newHash)
        ->and(DB::table('sso_outbox_events')->where('id', $event->id)->value('payload'))->not->toContain('new-password-123');

    Queue::assertPushedOn('sso-sync', SendSandboxSsoEvent::class, function (SendSandboxSsoEvent $job) use ($event): bool {
        return $job->eventId === $event->id;
    });
});

test('password reset writes an encrypted user.password_reset outbox event in the same transaction and dispatches the dashboard job', function (): void {
    Queue::fake();
    $user = User::factory()->internalAdmin()->create([
        'email' => 'sandbox-outbox-reset@example.test',
        'password' => 'old-password',
        'remember_token' => 'remember-token',
    ]);
    $token = Password::broker()->createToken($user);

    $this->post('/password/reset', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'reset-password-123',
        'password_confirmation' => 'reset-password-123',
    ])
        ->assertRedirect('/login')
        ->assertSessionHas('status', 'Password berhasil diperbarui. Silakan masuk kembali.');

    $fresh = $user->fresh();
    $newHash = (string) $fresh->getRawOriginal('password');

    expect(Hash::check('reset-password-123', $newHash))->toBeTrue()
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0);

    $event = SsoOutboxEvent::query()
        ->where('production_user_id', $user->id)
        ->where('type', 'user.password_reset')
        ->firstOrFail();

    expect($event->source)->toBe('dashboard')
        ->and($event->status)->toBe('pending')
        ->and($event->attempts)->toBe(0)
        ->and($event->payload)->toBe(['password_hash' => $newHash])
        ->and(DB::table('sso_outbox_events')->where('id', $event->id)->value('payload'))->not->toContain($newHash)
        ->and(DB::table('sso_outbox_events')->where('id', $event->id)->value('payload'))->not->toContain('reset-password-123');

    Queue::assertPushedOn('sso-sync', SendSandboxSsoEvent::class, function (SendSandboxSsoEvent $job) use ($event): bool {
        return $job->eventId === $event->id;
    });
});

test('rolls back password change and outbox event when an error occurs inside the transaction', function (): void {
    Queue::fake();
    $this->withoutExceptionHandling();
    $user = User::factory()->internalAdmin()->create(['password' => 'old-password']);
    $oldHash = (string) $user->getRawOriginal('password');

    SsoOutboxEvent::created(function (): void {
        throw new RuntimeException('force outbox rollback');
    });

    expect(function () use ($user): void {
        $this->actingAs($user)
            ->withSession(sandboxOutboxDashboardFullLoginSession())
            ->put('/account/password', [
                'current_password' => 'old-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);
    })->toThrow(RuntimeException::class, 'force outbox rollback');

    expect($user->fresh()->getRawOriginal('password'))->toBe($oldHash)
        ->and(Hash::check('old-password', (string) $user->fresh()->password))->toBeTrue()
        ->and(SsoOutboxEvent::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('rolls back password reset and outbox event when an error occurs inside the transaction', function (): void {
    Queue::fake();
    $this->withoutExceptionHandling();
    $user = User::factory()->internalAdmin()->create([
        'email' => 'sandbox-outbox-reset-rollback@example.test',
        'password' => 'old-password',
    ]);
    $oldHash = (string) $user->getRawOriginal('password');
    $token = Password::broker()->createToken($user);

    SsoOutboxEvent::created(function (): void {
        throw new RuntimeException('force outbox rollback');
    });

    expect(function () use ($user, $token): void {
        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'reset-password-123',
            'password_confirmation' => 'reset-password-123',
        ]);
    })->toThrow(RuntimeException::class, 'force outbox rollback');

    expect($user->fresh()->getRawOriginal('password'))->toBe($oldHash)
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(1)
        ->and(SsoOutboxEvent::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('logout records user.logout and sends it best-effort with a valid bridge assertion', function (): void {
    Queue::fake();
    $captured = [];

    Http::fake(function (ClientRequest $request) use (&$captured) {
        $captured[] = $request;

        return Http::response(['data' => ['event_id' => 'ignored', 'outcome' => 'processed']], 200);
    });

    $user = User::factory()->internalAdmin()->create(['remember_token' => 'remember-token']);

    $response = $this->actingAs($user)
        ->withSession(sandboxOutboxDashboardFullLoginSession())
        ->post('/logout');

    $response->assertRedirect('/login')
        ->assertSessionHas('status', 'Anda telah keluar.');

    $this->assertGuest();
    expect($user->fresh()->remember_token)->toBeNull()
        ->and($response->getCookie((string) config('session.cookie'), false))->not->toBeNull();

    $event = SsoOutboxEvent::query()
        ->where('production_user_id', $user->id)
        ->where('type', 'user.logout')
        ->firstOrFail();

    expect($event->source)->toBe('dashboard')
        ->and($event->status)->toBe('done')
        ->and($event->attempts)->toBe(1)
        ->and($event->processed_at)->not->toBeNull()
        ->and($event->last_error)->toBeNull()
        ->and($event->payload)->toBe([]);

    Queue::assertNothingPushed();
    expect($captured)->toHaveCount(1);

    $request = $captured[0];
    $body = json_decode($request->body(), true, 512, JSON_THROW_ON_ERROR);

    expect($request->method())->toBe('POST')
        ->and($request->url())->toBe('https://sandbox-portal.example/internal/sso/events')
        ->and($body['event_id'])->toBe($event->event_id)
        ->and($body['type'])->toBe('user.logout')
        ->and($body['production_user_id'])->toBe($user->id)
        ->and($body['occurred_at'])->toBe($event->created_at->toIso8601String())
        ->and($body['payload'])->toBe([]);

    $assertion = sandboxOutboxDashboardAssertionHeader($request);

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);
    $claims = $decoded['payload'];

    expect($decoded['header']['alg'])->toBe('RS256')
        ->and($decoded['header']['kid'])->toBe('bridge-kid-1')
        ->and($claims['iss'])->toBe('https://portal-production.example')
        ->and($claims['aud'])->toBe('sandbox-dashboard-internal')
        ->and($claims['sub'])->toBe((string) $user->id)
        ->and($claims['htm'])->toBe('POST')
        ->and($claims['htu'])->toBe('/internal/sso/events')
        ->and($claims['body_sha256'])->toBe(hash('sha256', $request->body()));
});

test('logout stays successful when sandbox times out, keeps the event pending, and schedules retry', function (): void {
    Queue::fake();
    Http::fake(function (): void {
        throw new ConnectionException('timeout with secret detail');
    });

    $user = User::factory()->internalAdmin()->create(['remember_token' => 'remember-token']);

    $response = $this->actingAs($user)
        ->withSession(sandboxOutboxDashboardFullLoginSession())
        ->post('/logout');

    $response->assertRedirect('/login')
        ->assertSessionHas('status', 'Anda telah keluar.');

    $this->assertGuest();

    $event = SsoOutboxEvent::query()
        ->where('production_user_id', $user->id)
        ->where('type', 'user.logout')
        ->firstOrFail();

    expect($event->source)->toBe('dashboard')
        ->and($event->status)->toBe('pending')
        ->and($event->attempts)->toBe(1)
        ->and($event->processed_at)->toBeNull()
        ->and($event->available_at->timestamp)->toBeGreaterThanOrEqual(now()->timestamp + 59)
        ->and($event->last_error)->toBe('Sandbox backchannel request timed out or could not connect.')
        ->and((string) $event->last_error)->not->toContain('secret detail');

    Queue::assertPushedOn('sso-sync', SendSandboxSsoEvent::class, function (SendSandboxSsoEvent $job) use ($event): bool {
        return $job->eventId === $event->id;
    });
});

test('dashboard outbox behavior is unchanged when backchannel is off or unconfigured', function (array $config): void {
    Queue::fake();
    Http::fake();
    config($config);
    $user = User::factory()->internalAdmin()->create(['password' => 'old-password']);

    $this->actingAs($user)
        ->withSession(sandboxOutboxDashboardFullLoginSession())
        ->post('/logout')
        ->assertRedirect('/login');

    expect(SsoOutboxEvent::query()->count())->toBe(0)
        ->and($user->fresh()->remember_token)->toBeNull();

    $this->actingAs($user)
        ->withSession(sandboxOutboxDashboardFullLoginSession())
        ->put('/account/password', [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect('/account/security');

    expect(Hash::check('new-password-123', (string) $user->fresh()->password))->toBeTrue()
        ->and(SsoOutboxEvent::query()->count())->toBe(0);

    Queue::assertNothingPushed();
    Http::assertNothingSent();
})->with([
    'flag off' => [['sandbox_environment.backchannel.enabled' => false]],
    'portal url null' => [[
        'sandbox_environment.backchannel.enabled' => true,
        'sandbox_environment.portal_url' => null,
    ]],
    'portal url blank' => [[
        'sandbox_environment.backchannel.enabled' => true,
        'sandbox_environment.portal_url' => '   ',
    ]],
]);

test('drain processes only dashboard source events and ignores gateway source events', function (): void {
    Queue::fake();
    $captured = [];

    Http::fake(function (ClientRequest $request) use (&$captured) {
        $captured[] = $request;

        return Http::response(['data' => ['event_id' => 'ignored', 'outcome' => 'processed']], 200);
    });

    $user = User::factory()->internalAdmin()->create();
    $dashboardEvent = createSandboxOutboxDashboardEventForTest($user, [
        'type' => 'user.logout',
        'payload' => [],
    ]);
    $gatewayEvent = createSandboxOutboxDashboardEventForTest($user, [
        'type' => 'user.deactivated',
        'source' => 'gateway',
        'payload' => [],
    ]);

    $this->artisan('sso:outbox:drain')
        ->expectsOutputToContain('Processed 1 sandbox outbox event(s).')
        ->assertSuccessful();

    expect($dashboardEvent->fresh()->status)->toBe('done')
        ->and($dashboardEvent->fresh()->attempts)->toBe(1)
        ->and($dashboardEvent->fresh()->processed_at)->not->toBeNull()
        ->and($gatewayEvent->fresh()->status)->toBe('pending')
        ->and($gatewayEvent->fresh()->attempts)->toBe(0);

    expect($captured)->toHaveCount(1);

    $body = json_decode($captured[0]->body(), true, 512, JSON_THROW_ON_ERROR);

    expect($body['event_id'])->toBe($dashboardEvent->event_id);

    (new SendSandboxSsoEvent($gatewayEvent->id))->handle(app(SandboxOutboxDispatcher::class));

    expect($gatewayEvent->fresh()->status)->toBe('pending')
        ->and($gatewayEvent->fresh()->attempts)->toBe(0)
        ->and($captured)->toHaveCount(1);
});

test('failed dashboard events can be retried manually and gateway events are rejected by the retry command', function (): void {
    Queue::fake();
    $user = User::factory()->internalAdmin()->create();
    $failedEvent = createSandboxOutboxDashboardEventForTest($user, [
        'status' => 'failed',
        'attempts' => 8,
        'processed_at' => now(),
        'last_error' => 'Sandbox backchannel returned HTTP 500.',
    ]);
    $gatewayEvent = createSandboxOutboxDashboardEventForTest($user, [
        'source' => 'gateway',
        'status' => 'failed',
        'attempts' => 8,
        'last_error' => 'Gateway failure.',
    ]);

    $this->artisan('sso:outbox:retry', ['id' => $failedEvent->id])
        ->expectsOutputToContain('Outbox event '.$failedEvent->id.' reset to pending.')
        ->assertSuccessful();

    $fresh = $failedEvent->fresh();

    expect($fresh->status)->toBe('pending')
        ->and($fresh->attempts)->toBe(0)
        ->and($fresh->processed_at)->toBeNull()
        ->and($fresh->last_error)->toBeNull()
        ->and($fresh->available_at->timestamp)->toBeLessThanOrEqual(now()->timestamp + 1);

    $this->artisan('sso:outbox:retry', ['id' => $gatewayEvent->id])
        ->expectsOutputToContain('Outbox event not found.')
        ->assertFailed();

    expect($gatewayEvent->fresh()->status)->toBe('failed');
});

test('retries dashboard events with backoff and marks failed after eight attempts without leaking secrets', function (): void {
    Queue::fake();
    Http::fake([
        'https://sandbox-portal.example/internal/sso/events' => Http::response('server-error-body', 500),
    ]);

    $user = User::factory()->internalAdmin()->create();
    $event = createSandboxOutboxDashboardEventForTest($user, [
        'type' => 'user.password_changed',
        'payload' => ['password_hash' => 'secret-outbox-hash'],
    ]);
    $dispatcher = app(SandboxOutboxDispatcher::class);

    $outcome = $dispatcher->deliverEvent($event->id);

    expect($outcome)->toBe('pending')
        ->and($event->fresh()->attempts)->toBe(1)
        ->and($event->fresh()->status)->toBe('pending')
        ->and($event->fresh()->last_error)->toBe('Sandbox backchannel returned HTTP 500.')
        ->and($event->fresh()->available_at->timestamp)->toBeGreaterThanOrEqual(now()->timestamp + 59);

    $backoff = [60, 300, 900, 3600, 10800, 21600, 43200, 86400];

    for ($attempt = 2; $attempt <= 8; $attempt++) {
        $this->travelTo($event->fresh()->available_at->copy()->addSecond());
        $nowBefore = now()->timestamp;
        $outcome = $dispatcher->deliverEvent($event->id, respectAvailableAt: true);
        $fresh = $event->fresh();

        expect($fresh->attempts)->toBe($attempt);

        if ($attempt < 8) {
            expect($outcome)->toBe('pending')
                ->and($fresh->status)->toBe('pending')
                ->and($fresh->available_at->timestamp)->toBeGreaterThanOrEqual($nowBefore + $backoff[$attempt - 1])
                ->and($fresh->available_at->timestamp)->toBeLessThanOrEqual($nowBefore + $backoff[$attempt - 1] + 1);
        } else {
            expect($outcome)->toBe('failed')
                ->and($fresh->status)->toBe('failed')
                ->and($fresh->last_error)->toBe('Sandbox backchannel returned HTTP 500.');
        }
    }

    expect((string) $event->fresh()->last_error)->not->toContain('secret-outbox-hash');
});
