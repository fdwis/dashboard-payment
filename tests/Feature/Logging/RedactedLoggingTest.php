<?php

use App\Logging\RedactSensitiveLogs;
use App\Models\User;
use App\Services\Auth\SecurityEventService;
use App\Services\Gateway\GatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('active logging channels configure sensitive data redaction tap', function () {
    foreach (['stack', 'single', 'daily', 'stderr', 'syslog', 'errorlog'] as $channel) {
        expect(config("logging.channels.{$channel}.tap"))->toContain(RedactSensitiveLogs::class);
    }
});

test('logging tap redacts secrets in context and message while preserving safe fields', function () {
    $channel = 'redacted_test_'.Str::lower(Str::random(8));
    $path = storage_path('logs/'.$channel.'.log');

    config(["logging.channels.{$channel}" => [
        'driver' => 'single',
        'path' => $path,
        'level' => 'debug',
        'replace_placeholders' => true,
        'tap' => [RedactSensitiveLogs::class],
    ]]);

    $jwt = 'eyJhbGciOiJSUzI1NiJ9.eyJzdWIiOiIxMjM0NTY3ODkwIn0.c2lnbmF0dXJlMTIzNDU2Nzg5MA';

    Log::channel($channel)->info(
        'Request failed with token=message-token-value and assertion '.$jwt,
        [
            'password' => 'secret-password',
            'otp' => '654321',
            'reset_token' => 'reset-token-secret',
            'assertion' => 'assertion-secret',
            'client_secret' => 'client-secret-value',
            'signing_key' => 'signing-key-value',
            'private_key' => "-----BEGIN PRIVATE KEY-----\nSUPER-SECRET-KEY\n-----END PRIVATE KEY-----",
            'nested' => [
                'token' => 'nested-token-secret',
                'safe' => 'visible-value',
            ],
            'safe' => 'safe-context-value',
            'request_id' => 'req-log-123',
        ],
    );

    $contents = (string) file_get_contents($path);

    foreach ([
        'message-token-value',
        $jwt,
        'secret-password',
        '654321',
        'reset-token-secret',
        'assertion-secret',
        'client-secret-value',
        'signing-key-value',
        'SUPER-SECRET-KEY',
        'nested-token-secret',
    ] as $secret) {
        expect($contents)->not->toContain($secret);
    }

    expect($contents)->toContain('visible-value');
    expect($contents)->toContain('safe-context-value');
    expect($contents)->toContain('req-log-123');
    expect($contents)->toContain('[REDACTED]');

    @unlink($path);
});

test('security event service never persists credentials and sanitizes request id', function () {
    $user = User::factory()->internalAdmin()->create();
    $events = app(SecurityEventService::class);

    $event = $events->record('auth.login.failed', $user, [
        'reason' => 'invalid_credentials',
        'password' => 'secret-password',
        'otp' => '654321',
        'reset_token' => 'reset-secret',
        'assertion' => 'assertion-secret',
        'client_secret' => 'client-secret',
        'signing_key' => 'signing-key',
        'private_key' => 'private-key',
    ]);

    expect($event->metadata)->toBe(['reason' => 'invalid_credentials']);

    $gatewayEvent = $events->record('auth.gateway.unauthenticated', $user, [
        'reason' => 'gateway_unauthorized',
        'request_id' => '  req-123.ok  '.str_repeat('x', 120),
        'password' => 'not-allowed',
    ]);

    expect($gatewayEvent->metadata['reason'])->toBe('gateway_unauthorized');
    expect($gatewayEvent->metadata)->not->toHaveKey('password');
    expect($gatewayEvent->metadata['request_id'])->toStartWith('req-123.ok');
    expect(strlen((string) $gatewayEvent->metadata['request_id']))->toBeLessThanOrEqual(100);

    $invalid = $events->record('auth.gateway.unauthenticated', $user, [
        'reason' => 'gateway_unauthorized',
        'request_id' => '<<<>>>',
    ]);

    expect($invalid->metadata)->not->toHaveKey('request_id');
});

test('gateway error handler logs safe correlation context without assertion or secrets', function () {
    Route::middleware('web')->get('/_test/gateway-log/{status}', function (Request $request, string $status) {
        throw new GatewayException(
            errorKey: 'gateway_unavailable',
            statusCode: (int) $status,
            requestId: 'gw-log-123',
            message: 'Layanan Payment Gateway sedang tidak dapat diakses.',
        );
    });

    Log::spy();

    $this->get('/_test/gateway-log/503')->assertStatus(503);

    Log::shouldHaveReceived('warning')->once()->with('Gateway request failed.', Mockery::on(function (array $context): bool {
        return $context === [
            'request_id' => 'gw-log-123',
            'status_code' => 503,
            'error_key' => 'gateway_unavailable',
        ];
    }));
});
