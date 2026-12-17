<?php

use App\Mail\MfaCodeMail;
use App\Models\LoginAttempt;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('login page is available to guests', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk')
        ->assertSee('Email')
        ->assertSee('Password');
});

test('non privileged internal staff logs in fully and is redirected to admin area', function () {
    $user = User::factory()->internalAdmin()->create([
        'email' => 'staff@example.test',
        'password' => 'secret-password',
    ]);

    $response = $this->post('/login', [
        'email' => 'staff@example.test',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/admin/dashboard');
    $this->assertAuthenticatedAs($user);
    expect(session('auth.full_login_at'))->not->toBeNull();
    expect(session('auth.last_activity_at'))->not->toBeNull();
    expect(session('auth.mfa_pending'))->toBeNull();

    expect(LoginAttempt::where('successful', true)->where('user_id', $user->id)->exists())->toBeTrue();
    expect(SecurityEvent::where('event', 'auth.login.succeeded')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('external member logs in fully and is redirected to portal area', function () {
    $user = User::factory()->externalMember(9)->create([
        'email' => 'member@example.test',
        'password' => 'secret-password',
    ]);

    $this->post('/login', [
        'email' => 'member@example.test',
        'password' => 'secret-password',
    ])->assertRedirect('/portal/dashboard');

    $this->assertAuthenticatedAs($user);
    expect(session('auth.full_login_at'))->not->toBeNull();
});

test('privileged user must complete mfa and otp email is sent', function () {
    Mail::fake();

    $owner = User::factory()->externalOwner(4)->create([
        'email' => 'owner@example.test',
        'password' => 'secret-password',
    ]);

    $response = $this->post('/login', [
        'email' => 'owner@example.test',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/mfa');
    $this->assertAuthenticatedAs($owner);
    expect(session('auth.mfa_pending'))->toBe($owner->id);
    expect(session('auth.full_login_at'))->toBeNull();
    expect(MfaChallenge::where('user_id', $owner->id)->count())->toBe(1);
    expect(SecurityEvent::where('event', 'auth.login.mfa_required')->exists())->toBeTrue();

    Mail::assertQueued(MfaCodeMail::class, fn (MfaCodeMail $mail) => $mail->hasTo($owner->email));
});

test('invalid credentials return the same generic error and record audited failures', function () {
    $wrongPasswordUser = User::factory()->internalAdmin()->create([
        'email' => 'wrong-pass@example.test',
        'password' => 'right-password',
    ]);
    $inactiveUser = User::factory()->internalAdmin()->inactive()->create([
        'email' => 'inactive@example.test',
        'password' => 'right-password',
    ]);
    $invalidRoleUser = User::factory()->create([
        'email' => 'invalid-role@example.test',
        'password' => 'right-password',
        'account_type' => User::ACCOUNT_TYPE_INTERNAL,
        'role' => 'unknown',
    ]);

    $cases = [
        [['email' => 'missing@example.test', 'password' => 'whatever-password'], null, 'invalid_credentials'],
        [['email' => 'wrong-pass@example.test', 'password' => 'wrong-password'], $wrongPasswordUser, 'invalid_credentials'],
        [['email' => 'inactive@example.test', 'password' => 'right-password'], $inactiveUser, 'account_inactive'],
        [['email' => 'invalid-role@example.test', 'password' => 'right-password'], $invalidRoleUser, 'invalid_account_configuration'],
    ];

    foreach ($cases as [$credentials, $user, $reason]) {
        $response = $this->from('/login')->post('/login', $credentials);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);
        $this->assertGuest();

        $attempt = LoginAttempt::query()->latest('id')->first();
        expect($attempt)->not->toBeNull();
        expect($attempt->email)->toBe($credentials['email']);
        expect($attempt->failure_reason)->toBe($reason);
        expect($attempt->successful)->toBeFalse();
        expect($attempt->user_id)->toBe($user?->id);

        $event = SecurityEvent::query()->where('event', 'auth.login.failed')->latest('id')->first();
        expect($event)->not->toBeNull();
        expect($event->metadata['reason'] ?? null)->toBe($reason);
        expect(json_encode($event->getAttributes()))->not->toContain($credentials['password']);
    }
});

test('unverified user with correct password gets limited session and verification notice redirect', function () {
    Mail::fake();

    $user = User::factory()->internalSuperAdmin()->unverified()->create([
        'email' => 'unverified@example.test',
        'password' => 'secret-password',
    ]);

    $this->post('/login', [
        'email' => 'unverified@example.test',
        'password' => 'secret-password',
    ])->assertRedirect('/email/verify');

    $this->assertAuthenticatedAs($user);
    expect(session('auth.full_login_at'))->toBeNull();
    expect(session('auth.mfa_pending'))->toBeNull();
    expect(SecurityEvent::where('event', 'auth.login.pending_verification')->where('user_id', $user->id)->exists())->toBeTrue();
    Mail::assertNotSent(MfaCodeMail::class);
});

test('login validation rejects malformed input with indonesian messages', function () {
    $this->from('/login')
        ->post('/login', ['email' => 'not-an-email', 'password' => ''])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email', 'password']);
});

test('login is rate limited and returns 429 with generic message', function () {
    $user = User::factory()->internalAdmin()->create([
        'email' => 'limited@example.test',
        'password' => 'secret-password',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from('/login')->post('/login', [
            'email' => 'limited@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect('/login');
    }

    $this->from('/login')
        ->post('/login', [
            'email' => 'limited@example.test',
            'password' => 'secret-password',
        ])
        ->assertStatus(429)
        ->assertSee('Terlalu banyak percobaan login');

    $this->assertGuest();
    expect(LoginAttempt::where('failure_reason', 'rate_limited')->exists())->toBeTrue();
    expect(SecurityEvent::where('event', 'auth.login.rate_limited')->exists())->toBeTrue();
});

test('login never sets a remember me cookie', function () {
    $user = User::factory()->internalAdmin()->create([
        'email' => 'no-remember@example.test',
        'password' => 'secret-password',
    ]);

    $response = $this->post('/login', [
        'email' => 'no-remember@example.test',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/admin/dashboard');
    $recallerName = auth()->guard('web')->getRecallerName();
    $response->assertCookieMissing($recallerName);
});
