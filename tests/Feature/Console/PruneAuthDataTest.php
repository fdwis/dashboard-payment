<?php

use App\Models\EmailChangeRequest;
use App\Models\LoginAttempt;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('prune auth data command deletes expired records and preserves recent data', function () {
    $user = User::factory()->internalAdmin()->create();

    $oldChallenge = MfaChallenge::factory()->for($user)->create([
        'expires_at' => now()->subHours(25),
    ]);
    $expiredJustNow = MfaChallenge::factory()->for($user)->create([
        'expires_at' => now()->subHours(23),
    ]);

    $oldEmailChange = EmailChangeRequest::factory()->for($user)->create([
        'expires_at' => now()->subHours(25),
    ]);
    $recentEmailChange = EmailChangeRequest::factory()->for($user)->create([
        'expires_at' => now()->subHours(23),
    ]);

    $oldLoginAttempt = LoginAttempt::factory()->create([
        'user_id' => $user->id,
        'created_at' => now()->subDays(91),
    ]);
    $recentLoginAttempt = LoginAttempt::factory()->create([
        'user_id' => $user->id,
        'created_at' => now()->subDays(89),
    ]);

    $oldSecurityEvent = SecurityEvent::factory()->forUser($user)->create([
        'created_at' => now()->subDays(181),
    ]);
    $recentSecurityEvent = SecurityEvent::factory()->forUser($user)->create([
        'created_at' => now()->subDays(179),
    ]);

    $this->artisan('dashboard:prune-auth-data')
        ->expectsOutputToContain('mfa_challenges=1')
        ->expectsOutputToContain('email_change_requests=1')
        ->expectsOutputToContain('login_attempts=1')
        ->expectsOutputToContain('security_events=1')
        ->assertSuccessful();

    expect(MfaChallenge::query()->whereKey($oldChallenge->id)->exists())->toBeFalse();
    expect(MfaChallenge::query()->whereKey($expiredJustNow->id)->exists())->toBeTrue();
    expect(EmailChangeRequest::query()->whereKey($oldEmailChange->id)->exists())->toBeFalse();
    expect(EmailChangeRequest::query()->whereKey($recentEmailChange->id)->exists())->toBeTrue();
    expect(LoginAttempt::query()->whereKey($oldLoginAttempt->id)->exists())->toBeFalse();
    expect(LoginAttempt::query()->whereKey($recentLoginAttempt->id)->exists())->toBeTrue();
    expect(SecurityEvent::query()->whereKey($oldSecurityEvent->id)->exists())->toBeFalse();
    expect(SecurityEvent::query()->whereKey($recentSecurityEvent->id)->exists())->toBeTrue();
    expect(User::query()->whereKey($user->id)->exists())->toBeTrue();

    $this->artisan('dashboard:prune-auth-data')
        ->expectsOutputToContain('mfa_challenges=0')
        ->expectsOutputToContain('email_change_requests=0')
        ->expectsOutputToContain('login_attempts=0')
        ->expectsOutputToContain('security_events=0')
        ->assertSuccessful();
});

test('prune auth data uses configured retention thresholds', function () {
    $user = User::factory()->internalAdmin()->create();

    config([
        'dashboard.retention.expired_auth_grace_hours' => 24,
        'dashboard.retention.login_attempts_days' => 90,
        'dashboard.retention.security_events_days' => 180,
    ]);

    $challenge = MfaChallenge::factory()->for($user)->create([
        'expires_at' => now()->subHours(24)->subMinute(),
    ]);
    $loginAttempt = LoginAttempt::factory()->create([
        'created_at' => now()->subDays(90)->subMinute(),
    ]);
    $event = SecurityEvent::factory()->forUser($user)->create([
        'created_at' => now()->subDays(180)->subMinute(),
    ]);

    $this->artisan('dashboard:prune-auth-data')->assertSuccessful();

    expect(MfaChallenge::query()->whereKey($challenge->id)->exists())->toBeFalse();
    expect(LoginAttempt::query()->whereKey($loginAttempt->id)->exists())->toBeFalse();
    expect(SecurityEvent::query()->whereKey($event->id)->exists())->toBeFalse();
});

test('daily scheduling is registered for prune auth data command', function () {
    $events = app(Schedule::class)->events();

    $scheduled = collect($events)->first(function ($event): bool {
        $command = is_string($event->command) ? $event->command : '';

        return str_contains($command, 'dashboard:prune-auth-data');
    });

    expect($scheduled)->not->toBeNull();
    expect($scheduled->expression)->toBe('0 0 * * *');
});
