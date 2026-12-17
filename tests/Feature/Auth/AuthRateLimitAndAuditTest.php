<?php

use App\Models\LoginAttempt;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\LoginAttemptService;
use App\Services\Auth\SecurityEventService;
use Illuminate\Http\Request;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('security event service persists only allowlisted safe metadata', function () {
    $user = User::factory()->internalAdmin()->create();
    $request = Request::create('/login', 'POST', [], [], [], [
        'REMOTE_ADDR' => '203.0.113.10',
        'HTTP_USER_AGENT' => 'DashboardTestAgent/1.0',
    ]);

    $event = app(SecurityEventService::class)->record(
        'auth.login.failed',
        $user,
        [
            'reason' => 'invalid_credentials',
            'password' => 'plain-secret',
            'token' => 'token-secret',
            'unknown_key' => 'should-not-persist',
        ],
        $request,
    );

    expect($event->user_id)->toBe($user->id);
    expect($event->event)->toBe('auth.login.failed');
    expect($event->ip_address)->toBe('203.0.113.10');
    expect($event->user_agent)->toBe('DashboardTestAgent/1.0');
    expect($event->metadata)->toBe(['reason' => 'invalid_credentials']);

    $raw = json_encode(SecurityEvent::query()->find($event->id)->getAttributes());
    expect($raw)->not->toContain('plain-secret');
    expect($raw)->not->toContain('token-secret');
    expect($raw)->not->toContain('should-not-persist');
});

test('security event service drops metadata for events without allowlist but keeps allowed attempt metadata', function () {
    $user = User::factory()->internalAdmin()->create();
    $request = Request::create('/mfa/verify', 'POST');

    $mfaEvent = app(SecurityEventService::class)->record('auth.mfa.failed', $user, [
        'reason' => 'invalid_code',
        'attempts_remaining' => 4,
        'otp' => '123456',
    ], $request);

    expect($mfaEvent->metadata)->toBe([
        'reason' => 'invalid_code',
        'attempts_remaining' => 4,
    ]);

    $unknown = app(SecurityEventService::class)->record('auth.custom.unknown', $user, [
        'reason' => 'value',
    ], $request);

    expect($unknown->metadata)->toBeNull();
});

test('login attempt service stores sanitized attempt records', function () {
    $user = User::factory()->internalAdmin()->create();
    $request = Request::create('/login', 'POST', [], [], [], [
        'REMOTE_ADDR' => '198.51.100.7',
        'HTTP_USER_AGENT' => 'AttemptAgent/2.0',
    ]);

    $attempt = app(LoginAttemptService::class)->record(
        email: 'staff@example.test',
        user: $user,
        successful: false,
        failureReason: 'invalid_credentials',
        request: $request,
    );

    expect($attempt->email)->toBe('staff@example.test');
    expect($attempt->user_id)->toBe($user->id);
    expect($attempt->ip_address)->toBe('198.51.100.7');
    expect($attempt->user_agent)->toBe('AttemptAgent/2.0');
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('invalid_credentials');
    expect($attempt->created_at)->toBeInstanceOf(DateTimeInterface::class);
    expect(LoginAttempt::query()->find($attempt->id)->getAttributes())->not->toHaveKey('password');
});

test('auth rate limiter enforces limits per action and key and can be cleared', function () {
    $limiter = app(AuthRateLimiter::class);
    config(['dashboard.rate_limits.login.attempts' => 2, 'dashboard.rate_limits.login.decay_seconds' => 60]);

    $limiter->clear('login', 'a@example.test|1.2.3.4');

    expect($limiter->tooManyAttempts('login', 'a@example.test|1.2.3.4'))->toBeFalse();
    $limiter->hit('login', 'a@example.test|1.2.3.4');
    $limiter->hit('login', 'a@example.test|1.2.3.4');

    expect($limiter->tooManyAttempts('login', 'a@example.test|1.2.3.4'))->toBeTrue();
    expect($limiter->tooManyAttempts('login', 'b@example.test|1.2.3.4'))->toBeFalse();
    expect($limiter->availableIn('login', 'a@example.test|1.2.3.4'))->toBeGreaterThan(0);

    $limiter->clear('login', 'a@example.test|1.2.3.4');

    expect($limiter->tooManyAttempts('login', 'a@example.test|1.2.3.4'))->toBeFalse();
});

test('configured rate limits and auth security defaults are present', function () {
    expect(config('dashboard.rate_limits.login.attempts'))->toBe(5);
    expect(config('dashboard.rate_limits.login_ip.attempts'))->toBe(20);
    expect(config('dashboard.rate_limits.mfa_verify.attempts'))->toBe(10);
    expect(config('dashboard.rate_limits.mfa_resend.attempts'))->toBe(3);
    expect(config('dashboard.rate_limits.password_reset_request.attempts'))->toBe(3);
    expect(config('dashboard.rate_limits.password_reset_submit.attempts'))->toBe(5);
    expect(config('dashboard.rate_limits.email_verification_resend.attempts'))->toBe(3);
    expect(config('dashboard.rate_limits.email_change_request.attempts'))->toBe(3);
    expect(config('dashboard.email_verification.signed_url_ttl_minutes'))->toBe(60);
    expect(config('dashboard.email_change.ttl_minutes'))->toBe(60);
});
