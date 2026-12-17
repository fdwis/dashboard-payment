<?php

use App\Mail\VerifyEmailMail;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('verification notice requires authentication', function () {
    $this->get('/email/verify')->assertRedirect('/login');
});

test('unverified user sees verification notice while verified user is redirected home', function () {
    $unverified = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($unverified)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->get('/email/verify')
        ->assertOk()
        ->assertSee($unverified->email)
        ->assertSee('Kirim Ulang Link Verifikasi');

    $verified = User::factory()->internalAdmin()->create();

    $this->actingAs($verified)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->get('/email/verify')
        ->assertRedirect('/admin/dashboard');
});

test('resend verification sends signed link email and enforces cooldown', function () {
    Mail::fake();

    $user = User::factory()->internalAdmin()->unverified()->create([
        'email' => 'verify-resend@example.test',
    ]);

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->from('/email/verify')
        ->post('/email/verification-notification')
        ->assertRedirect('/email/verify')
        ->assertSessionHas('status', 'Link verifikasi telah dikirim ulang ke email Anda.');

    Mail::assertQueued(VerifyEmailMail::class, function (VerifyEmailMail $mail) use ($user): bool {
        return $mail->hasTo($user->email)
            && str_contains($mail->verificationUrl, '/email/verify/'.$user->id.'/'.sha1($user->email));
    });
    expect(SecurityEvent::where('event', 'auth.email.verification_resent')->where('user_id', $user->id)->exists())->toBeTrue();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->from('/email/verify')
        ->post('/email/verification-notification')
        ->assertRedirect('/email/verify')
        ->assertSessionHasErrors('email');

    Mail::assertQueuedCount(1);
});

test('resend verification is rate limited', function () {
    Mail::fake();
    config(['dashboard.rate_limits.email_verification_resend.attempts' => 1]);

    $user = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->post('/email/verification-notification')
        ->assertRedirect('/email/verify');

    Cache::forget('auth:verify-email-cooldown:'.$user->id);

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->post('/email/verification-notification')
        ->assertStatus(429)
        ->assertSee('Terlalu banyak permintaan verifikasi email');
});

test('valid signed verification url verifies email and logs out limited session', function () {
    $user = User::factory()->internalSuperAdmin()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->get($url)
        ->assertRedirect('/login')
        ->assertSessionHas('status', 'Email berhasil diverifikasi. Silakan masuk.');

    $this->assertGuest();
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    expect(SecurityEvent::where('event', 'auth.email.verified')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('invalid, tampered, or expired verification urls are rejected', function () {
    $user = User::factory()->internalAdmin()->unverified()->create();

    $wrongHashUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1('wrong-email@example.test'),
    ]);
    $this->get($wrongHashUrl)->assertForbidden();

    $expiredUrl = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);
    $this->get($expiredUrl)->assertForbidden();

    $this->get('/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('authenticated unverified user is routed to verification notice from root', function () {
    $user = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->get('/')
        ->assertRedirect('/email/verify');
});
