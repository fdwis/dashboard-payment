<?php

use App\Models\EmailChangeRequest;
use App\Models\LoginAttempt;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('dashboard auth tables exist without altering gateway owned users schema', function () {
    expect(Schema::hasTable('mfa_challenges'))->toBeTrue();
    expect(Schema::hasTable('email_change_requests'))->toBeTrue();
    expect(Schema::hasTable('login_attempts'))->toBeTrue();
    expect(Schema::hasTable('security_events'))->toBeTrue();

    expect(Schema::getColumnListing('mfa_challenges'))->toContain(
        'user_id',
        'channel',
        'code_hash',
        'expires_at',
        'attempts',
        'max_attempts',
        'consumed_at',
        'last_sent_at',
        'ip_address',
        'user_agent',
    );
    expect(Schema::getColumnListing('email_change_requests'))->toContain(
        'user_id',
        'old_email',
        'new_email',
        'token_hash',
        'expires_at',
        'consumed_at',
    );
    expect(Schema::getColumnListing('login_attempts'))->toContain(
        'email',
        'user_id',
        'successful',
        'failure_reason',
        'created_at',
    );
    expect(Schema::hasColumn('login_attempts', 'updated_at'))->toBeFalse();
    expect(Schema::getColumnListing('security_events'))->toContain(
        'user_id',
        'event',
        'metadata',
        'created_at',
    );
    expect(Schema::hasColumn('security_events', 'updated_at'))->toBeFalse();
});

test('mfa challenge casts attrs and hides code hash', function () {
    $challenge = MfaChallenge::factory()->create();

    expect($challenge->user)->toBeInstanceOf(User::class);
    expect($challenge->attempts)->toBeInt();
    expect($challenge->max_attempts)->toBeInt();
    expect($challenge->expires_at)->toBeInstanceOf(DateTimeInterface::class);
    expect($challenge->isConsumed())->toBeFalse();
    expect($challenge->isExpired())->toBeFalse();
    expect($challenge->toArray())->not->toHaveKey('code_hash');

    expect(MfaChallenge::factory()->expired()->create()->isExpired())->toBeTrue();
    expect(MfaChallenge::factory()->consumed()->create()->isConsumed())->toBeTrue();
});

test('email change request casts attrs and hides token hash', function () {
    $request = EmailChangeRequest::factory()->create();

    expect($request->user)->toBeInstanceOf(User::class);
    expect($request->expires_at)->toBeInstanceOf(DateTimeInterface::class);
    expect($request->isConsumed())->toBeFalse();
    expect($request->isExpired())->toBeFalse();
    expect($request->toArray())->not->toHaveKey('token_hash');

    expect(EmailChangeRequest::factory()->expired()->create()->isExpired())->toBeTrue();
    expect(EmailChangeRequest::factory()->consumed()->create()->isConsumed())->toBeTrue();
});

test('login attempt and security event store timestamps and metadata safely', function () {
    $user = User::factory()->create();

    $attempt = LoginAttempt::factory()->forUser($user)->successful()->create();
    expect($attempt->successful)->toBeTrue();
    expect($attempt->created_at)->toBeInstanceOf(DateTimeInterface::class);
    expect($attempt->user->is($user))->toBeTrue();

    $event = SecurityEvent::factory()->forUser($user)->create([
        'event' => 'auth.login.succeeded',
        'metadata' => ['account_type' => 'internal'],
    ]);
    expect($event->metadata)->toBe(['account_type' => 'internal']);
    expect($event->created_at)->toBeInstanceOf(DateTimeInterface::class);
    expect($event->user->is($user))->toBeTrue();
});
