<?php

use App\Models\SandboxSsoEvent;
use App\Models\SandboxUserLink;
use App\Models\User;
use App\Services\Sandbox\BridgeAssertionSigner;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;
use Tests\TestCase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    $pair = GatewayKeys::pair();

    GatewayKeys::configure();

    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.bridge.issuer' => 'https://pay.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $pair['private']],
    ]);

    $this->app['env'] = 'sandbox';
    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function sandboxSsoEventPayloadForTest(string $type = 'user.logout', array $overrides = []): array
{
    $payload = [
        'event_id' => (string) Str::uuid(),
        'type' => $type,
        'production_user_id' => 123,
        'occurred_at' => now()->toIso8601String(),
        'payload' => [],
    ];

    if (in_array($type, ['user.password_changed', 'user.password_reset'], true)) {
        $payload['payload'] = [
            'password_hash' => password_hash('new-sandbox-password', PASSWORD_BCRYPT, ['cost' => 10]),
        ];
    }

    return array_replace_recursive($payload, $overrides);
}

/**
 * @param  array<string, mixed>  $payload
 */
function sendSandboxSsoEventRequest(
    TestCase $test,
    array $payload,
    bool $withAssertion = true,
    ?string $assertion = null,
): TestResponse {
    $target = '/internal/sso/events';
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $headers = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ];

    if ($withAssertion) {
        $subject = (int) ($payload['production_user_id'] ?? 1);

        $assertion ??= app(BridgeAssertionSigner::class)->sign(
            (string) ($subject > 0 ? $subject : 1),
            'POST',
            $target,
            '',
            $body,
        );
        $headers['HTTP_X_SANDBOX_BRIDGE_ASSERTION'] = $assertion;
    }

    return $test->call('POST', $target, [], [], [], $headers, $body);
}

/**
 * @param  array<string, mixed>  $userOverrides
 * @return array{0: User, 1: SandboxUserLink}
 */
function createSandboxSsoEventLinkedUserForTest(int $productionUserId = 123, array $userOverrides = []): array
{
    $user = User::factory()->externalOwner(12)->create(array_merge([
        'email' => 'sso-event-user-'.$productionUserId.'@example.test',
        'password' => Hash::make('old-sandbox-password'),
    ], $userOverrides));

    $link = SandboxUserLink::query()->create([
        'production_user_id' => $productionUserId,
        'production_organization_id' => 10,
        'sandbox_user_id' => $user->id,
        'last_synced_at' => now()->subMinutes(5),
    ]);

    return [$user, $link];
}

function createSandboxSsoEventSessionForTest(int $userId, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $userId,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'sandbox-browser',
        'payload' => base64_encode(serialize([])),
        'last_activity' => now()->timestamp,
    ]);
}

test('user.logout deletes all sandbox sessions for the linked user and records processed', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    $otherUser = User::factory()->externalOwner(13)->create();
    createSandboxSsoEventSessionForTest($user->id, 'sandbox-session-handoff');
    createSandboxSsoEventSessionForTest($user->id, 'sandbox-session-direct');
    createSandboxSsoEventSessionForTest($otherUser->id, 'other-sandbox-session');
    createSandboxSsoEventSessionForTest(999, 'production-session-id');
    $payload = sandboxSsoEventPayloadForTest('user.logout');

    $response = sendSandboxSsoEventRequest($this, $payload);

    $response->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'processed',
            ],
        ]);

    $event = SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->firstOrFail();

    expect($event->type)->toBe('user.logout')
        ->and($event->production_user_id)->toBe(123)
        ->and($event->sandbox_user_id)->toBe($user->id)
        ->and($event->outcome)->toBe('processed')
        ->and($event->processed_at)->not->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('id', 'other-sandbox-session')->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'production-session-id')->exists())->toBeTrue();
});

test('user.deactivated calls gateway users/status, deactivates the sandbox user, and revokes sessions', function (): void {
    [$user, $link] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'deactivated-session');
    $requests = [];

    Http::fake(function (ClientRequest $request) use (&$requests, $user) {
        $requests[] = $request;

        if (str_ends_with($request->url(), '/api/internal/sso/users/status')) {
            return Http::response([
                'data' => [
                    'sandbox_user_id' => $user->id,
                    'status' => 'inactive',
                ],
            ], 200);
        }

        return Http::response(['error' => 'unexpected'], 500);
    });

    $payload = sandboxSsoEventPayloadForTest('user.deactivated');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'processed',
            ],
        ]);

    $fresh = $user->fresh();
    $event = SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->firstOrFail();

    expect($fresh->status)->toBe('inactive')
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and($event->outcome)->toBe('processed')
        ->and($event->sandbox_user_id)->toBe($user->id)
        ->and($event->processed_at)->not->toBeNull()
        ->and($link->fresh()->last_synced_at->timestamp)->toBeGreaterThan(now()->subMinute()->timestamp)
        ->and($requests)->toHaveCount(1)
        ->and($requests[0]->url())->toBe('http://gateway.test/api/internal/sso/users/status')
        ->and(json_decode($requests[0]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe([
            'production_user_id' => 123,
            'status' => 'inactive',
        ]);

    $assertionHeader = $requests[0]->header('X-Sandbox-Service-Assertion');
    $assertion = is_array($assertionHeader) ? ($assertionHeader[0] ?? null) : $assertionHeader;

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();
});

test('user.reactivated calls gateway users/status, activates the sandbox user, and keeps sessions', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest(123, [
        'status' => User::STATUS_INACTIVE,
    ]);
    createSandboxSsoEventSessionForTest($user->id, 'reactivated-session');
    $requests = [];

    Http::fake(function (ClientRequest $request) use (&$requests, $user) {
        $requests[] = $request;

        if (str_ends_with($request->url(), '/api/internal/sso/users/status')) {
            return Http::response([
                'data' => [
                    'sandbox_user_id' => $user->id,
                    'status' => 'active',
                ],
            ], 200);
        }

        return Http::response(['error' => 'unexpected'], 500);
    });

    $payload = sandboxSsoEventPayloadForTest('user.reactivated');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'processed',
            ],
        ]);

    expect($user->fresh()->status)->toBe('active')
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1)
        ->and($requests)->toHaveCount(1)
        ->and(json_decode($requests[0]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe([
            'production_user_id' => 123,
            'status' => 'active',
        ]);
});

test('password events update the linked sandbox user password hash without revoking sessions', function (string $type): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'password-event-session');
    $newHash = password_hash('updated-production-password', PASSWORD_BCRYPT, ['cost' => 10]);
    $payload = sandboxSsoEventPayloadForTest($type, [
        'payload' => ['password_hash' => $newHash],
    ]);

    $response = sendSandboxSsoEventRequest($this, $payload);

    $response->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'processed',
            ],
        ]);

    $fresh = $user->fresh();
    $event = SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->firstOrFail();

    expect($fresh->getRawOriginal('password'))->toBe($newHash)
        ->and(Hash::check('updated-production-password', $fresh->getRawOriginal('password')))->toBeTrue()
        ->and(Hash::check('old-sandbox-password', $fresh->getRawOriginal('password')))->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1)
        ->and($event->outcome)->toBe('processed')
        ->and($event->sandbox_user_id)->toBe($user->id)
        ->and($event->processed_at)->not->toBeNull()
        ->and($response->getContent())->not->toContain($newHash);
})->with(['user.password_changed', 'user.password_reset']);

test('unlinked events are recorded as ignored_unlinked without side effects', function (string $type): void {
    Http::fake();
    $user = User::factory()->externalOwner(12)->create([
        'email' => 'unlinked-sso-event-user@example.test',
        'password' => Hash::make('unchanged-password'),
    ]);
    $oldRawPassword = (string) $user->getRawOriginal('password');
    $payload = sandboxSsoEventPayloadForTest($type);

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'ignored_unlinked',
            ],
        ]);

    $event = SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->firstOrFail();

    expect($event->outcome)->toBe('ignored_unlinked')
        ->and($event->sandbox_user_id)->toBeNull()
        ->and($event->processed_at)->not->toBeNull()
        ->and($user->fresh()->getRawOriginal('password'))->toBe($oldRawPassword);

    Http::assertNothingSent();
})->with([
    'user.logout',
    'user.deactivated',
    'user.reactivated',
    'user.password_changed',
    'user.password_reset',
]);

test('duplicate events return ignored_duplicate and do not repeat side effects', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'first-logout-session');
    $payload = sandboxSsoEventPayloadForTest('user.logout');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertJsonPath('data.outcome', 'processed');

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    createSandboxSsoEventSessionForTest($user->id, 'after-first-event-session');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $payload['event_id'],
                'outcome' => 'ignored_duplicate',
            ],
        ]);

    expect(SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->count())->toBe(1)
        ->and(SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->value('outcome'))->toBe('processed')
        ->and(DB::table('sessions')->where('id', 'after-first-event-session')->exists())->toBeTrue();
});

test('returns the stored outcome when an event id already exists with a different outcome', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    $eventId = (string) Str::uuid();
    SandboxSsoEvent::query()->create([
        'event_id' => $eventId,
        'type' => 'user.password_changed',
        'production_user_id' => 123,
        'sandbox_user_id' => null,
        'outcome' => 'ignored_unlinked',
        'processed_at' => now()->subMinute(),
    ]);
    $newHash = password_hash('should-not-be-applied', PASSWORD_BCRYPT, ['cost' => 10]);
    $payload = sandboxSsoEventPayloadForTest('user.password_changed', [
        'event_id' => $eventId,
        'payload' => ['password_hash' => $newHash],
    ]);

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'event_id' => $eventId,
                'outcome' => 'ignored_unlinked',
            ],
        ]);

    expect($user->fresh()->getRawOriginal('password'))->not->toBe($newHash)
        ->and(SandboxSsoEvent::query()->where('event_id', $eventId)->count())->toBe(1)
        ->and(SandboxSsoEvent::query()->where('event_id', $eventId)->value('outcome'))->toBe('ignored_unlinked');
});

test('maps gateway ignored_unlinked during status sync to ignored_unlinked without revoking sessions', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'still-active-session');

    Http::fake([
        'http://gateway.test/api/internal/sso/users/status' => Http::response([
            'data' => [
                'sandbox_user_id' => null,
                'status' => 'ignored_unlinked',
            ],
        ], 200),
    ]);

    $payload = sandboxSsoEventPayloadForTest('user.deactivated');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertJsonPath('data.outcome', 'ignored_unlinked');

    expect($user->fresh()->status)->toBe('active')
        ->and(DB::table('sessions')->where('id', 'still-active-session')->exists())->toBeTrue()
        ->and(SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->value('outcome'))->toBe('ignored_unlinked');
});

test('returns a safe 5xx response on operational gateway failure without recording the event', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'failed-status-session');

    Http::fake([
        'http://gateway.test/api/internal/sso/users/status' => Http::response([
            'message' => 'Internal server error',
        ], 500),
    ]);

    $payload = sandboxSsoEventPayloadForTest('user.deactivated');

    sendSandboxSsoEventRequest($this, $payload)
        ->assertStatus(502)
        ->assertExactJson(['error' => 'sandbox_gateway_unavailable']);

    expect(SandboxSsoEvent::query()->where('event_id', $payload['event_id'])->exists())->toBeFalse()
        ->and($user->fresh()->status)->toBe('active')
        ->and(DB::table('sessions')->where('id', 'failed-status-session')->exists())->toBeTrue();
});

test('validates event payload and requires a valid bridge assertion', function (): void {
    $invalidPayload = sandboxSsoEventPayloadForTest('user.password_changed', [
        'event_id' => 'not-a-uuid',
        'type' => 'user.deleted',
        'production_user_id' => 0,
        'occurred_at' => 'not-a-date',
        'payload' => ['password_hash' => ''],
    ]);

    sendSandboxSsoEventRequest($this, $invalidPayload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'event_id',
            'type',
            'production_user_id',
            'occurred_at',
            'payload.password_hash',
        ]);

    $missingHash = sandboxSsoEventPayloadForTest('user.password_reset', [
        'payload' => ['password_hash' => ''],
    ]);

    sendSandboxSsoEventRequest($this, $missingHash)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['payload.password_hash']);

    $validPayload = sandboxSsoEventPayloadForTest('user.logout');

    sendSandboxSsoEventRequest($this, $validPayload, false)
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);

    $body = json_encode($validPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $assertion = app(BridgeAssertionSigner::class)->sign('123', 'POST', '/internal/sso/events', '', $body);

    sendSandboxSsoEventRequest($this, $validPayload, true, $assertion)->assertOk();
    sendSandboxSsoEventRequest($this, $validPayload, true, $assertion)->assertUnauthorized();

    expect(SandboxSsoEvent::query()->count())->toBe(1);
});

test('accepts non-password events without a payload field', function (): void {
    [$user] = createSandboxSsoEventLinkedUserForTest();
    createSandboxSsoEventSessionForTest($user->id, 'no-payload-session');
    $payload = sandboxSsoEventPayloadForTest('user.logout');
    unset($payload['payload']);

    sendSandboxSsoEventRequest($this, $payload)
        ->assertOk()
        ->assertJsonPath('data.outcome', 'processed');

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});
