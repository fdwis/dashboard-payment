<?php

use App\Mail\MfaCodeMail;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function privilegedUserForMfa(array $overrides = []): User
{
    return User::factory()->internalSuperAdmin()->create(array_merge([
        'email' => 'mfa@example.test',
        'password' => 'secret-password',
    ], $overrides));
}

function loginAndExtractMfaCode(object $test, User $user): string
{
    $test->post('/login', [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect('/mfa');

    $code = null;

    Mail::assertQueued(MfaCodeMail::class, function (MfaCodeMail $mail) use (&$code, $user): bool {
        if (! $mail->hasTo($user->email)) {
            return false;
        }

        $code = $mail->code;

        return true;
    });

    expect($code)->not->toBeNull();

    return (string) $code;
}

test('privileged login creates hashed challenge and sends six digit otp mail', function () {
    Mail::fake();
    $user = privilegedUserForMfa();

    $code = loginAndExtractMfaCode($this, $user);

    $challenge = MfaChallenge::query()->where('user_id', $user->id)->first();

    expect($code)->toMatch('/^\d{6}$/');
    expect($challenge)->not->toBeNull();
    expect($challenge->code_hash)->toHaveLength(64);
    expect($challenge->code_hash)->not->toBe($code);
    expect($challenge->channel)->toBe('email');
    expect($challenge->attempts)->toBe(0);
    expect($challenge->max_attempts)->toBe(5);
    expect($challenge->expires_at->between(now()->addMinutes(4), now()->addMinutes(6)))->toBeTrue();
    expect(SecurityEvent::where('event', 'auth.mfa.sent')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('correct otp establishes full login and consumes challenge', function () {
    Mail::fake();
    $user = privilegedUserForMfa();
    $code = loginAndExtractMfaCode($this, $user);

    $this->post('/mfa/verify', ['code' => $code])
        ->assertRedirect('/admin/dashboard')
        ->assertSessionHas('status', 'Verifikasi berhasil. Anda telah masuk.');

    $this->assertAuthenticatedAs($user);
    expect(session('auth.full_login_at'))->not->toBeNull();
    expect(session('auth.mfa_pending'))->toBeNull();
    expect(MfaChallenge::where('user_id', $user->id)->first()->consumed_at)->not->toBeNull();
    expect(SecurityEvent::where('event', 'auth.mfa.succeeded')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('wrong otp increments attempts and returns generic error', function () {
    Mail::fake();
    $user = privilegedUserForMfa();
    $code = loginAndExtractMfaCode($this, $user);
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    $this->from('/mfa')
        ->post('/mfa/verify', ['code' => $wrongCode])
        ->assertRedirect('/mfa')
        ->assertSessionHasErrors(['code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);

    $challenge = MfaChallenge::where('user_id', $user->id)->first();
    expect($challenge->attempts)->toBe(1);
    expect($challenge->consumed_at)->toBeNull();
    expect(session('auth.full_login_at'))->toBeNull();

    $event = SecurityEvent::query()->where('event', 'auth.mfa.failed')->latest('id')->first();
    expect($event->metadata)->toBe(['reason' => 'invalid_code', 'attempts_remaining' => 4]);

    $this->post('/mfa/verify', ['code' => $code])->assertRedirect('/admin/dashboard');
});

test('otp challenge is cancelled after five failed attempts', function () {
    Mail::fake();
    $user = privilegedUserForMfa();
    $code = loginAndExtractMfaCode($this, $user);
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    for ($i = 0; $i < 5; $i++) {
        $this->from('/mfa')->post('/mfa/verify', ['code' => $wrongCode])->assertRedirect('/mfa');
    }

    $challenge = MfaChallenge::where('user_id', $user->id)->first();
    expect($challenge->attempts)->toBe(5);
    expect($challenge->consumed_at)->not->toBeNull();
    expect(SecurityEvent::where('event', 'auth.mfa.failed')->get()->last()->metadata)
        ->toBe(['reason' => 'max_attempts', 'attempts_remaining' => 0]);

    $this->from('/mfa')
        ->post('/mfa/verify', ['code' => $code])
        ->assertRedirect('/mfa')
        ->assertSessionHasErrors('code');

    expect(session('auth.full_login_at'))->toBeNull();
});

test('expired otp is rejected and challenge is consumed', function () {
    Mail::fake();
    $user = privilegedUserForMfa();
    $code = loginAndExtractMfaCode($this, $user);

    $this->travel(6)->minutes();

    $this->from('/mfa')
        ->post('/mfa/verify', ['code' => $code])
        ->assertRedirect('/mfa')
        ->assertSessionHasErrors('code');

    expect(MfaChallenge::where('user_id', $user->id)->first()->consumed_at)->not->toBeNull();
    expect(SecurityEvent::where('event', 'auth.mfa.expired')->where('user_id', $user->id)->exists())->toBeTrue();
    expect(session('auth.full_login_at'))->toBeNull();
});

test('resend enforces cooldown and invalidates previous challenge after cooldown', function () {
    Mail::fake();
    $user = privilegedUserForMfa();
    $firstCode = loginAndExtractMfaCode($this, $user);

    $this->from('/mfa')
        ->post('/mfa/resend')
        ->assertRedirect('/mfa')
        ->assertSessionHasErrors('code');

    Mail::assertQueuedCount(1);

    $this->travel(61)->seconds();

    $this->post('/mfa/resend')
        ->assertRedirect('/mfa')
        ->assertSessionHas('status', 'Kode OTP baru telah dikirim ke email Anda.');

    Mail::assertQueuedCount(2);
    expect(MfaChallenge::where('user_id', $user->id)->count())->toBe(2);
    expect(MfaChallenge::where('user_id', $user->id)->oldest('id')->first()->consumed_at)->not->toBeNull();

    $secondCode = null;
    Mail::assertQueued(MfaCodeMail::class, function (MfaCodeMail $mail) use (&$secondCode, $firstCode): bool {
        if ($secondCode === null && $mail->code !== $firstCode) {
            $secondCode = $mail->code;

            return true;
        }

        return false;
    });

    $this->post('/mfa/verify', ['code' => (string) $secondCode])->assertRedirect('/admin/dashboard');
});

test('mfa verification is rate limited', function () {
    Mail::fake();
    config(['dashboard.rate_limits.mfa_verify.attempts' => 2]);
    $user = privilegedUserForMfa();
    $code = loginAndExtractMfaCode($this, $user);
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    $this->from('/mfa')->post('/mfa/verify', ['code' => $wrongCode])->assertRedirect('/mfa');
    $this->from('/mfa')->post('/mfa/verify', ['code' => $wrongCode])->assertRedirect('/mfa');

    $this->from('/mfa')
        ->post('/mfa/verify', ['code' => $wrongCode])
        ->assertStatus(429)
        ->assertSee('Terlalu banyak percobaan verifikasi OTP');
});
