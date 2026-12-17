<?php

use App\Mail\EmailChangedNoticeMail;
use App\Mail\VerifyNewEmailMail;
use App\Models\EmailChangeRequest;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function fullSessionForEmailChange(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

test('user can request email change and verification mail is sent to new email', function () {
    Mail::fake();

    $user = User::factory()->internalAdmin()->create([
        'email' => 'old-email@example.test',
        'password' => 'secret-password',
    ]);

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->put('/account/email', [
            'email' => 'new-email@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHas('status', 'Link verifikasi telah dikirim ke email baru. Email lama tetap aktif sampai verifikasi selesai.');

    $user->refresh();
    expect($user->email)->toBe('old-email@example.test');

    $change = EmailChangeRequest::query()->where('user_id', $user->id)->first();
    expect($change)->not->toBeNull();
    expect($change->old_email)->toBe('old-email@example.test');
    expect($change->new_email)->toBe('new-email@example.test');
    expect($change->consumed_at)->toBeNull();
    expect($change->token_hash)->toHaveLength(64);
    expect($change->expires_at->isFuture())->toBeTrue();

    Mail::assertQueued(VerifyNewEmailMail::class, fn (VerifyNewEmailMail $mail) => $mail->hasTo('new-email@example.test')
        && str_contains($mail->verificationUrl, '/account/email/verify/'));

    expect(SecurityEvent::where('event', 'auth.email.change_requested')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('email change request validates password, uniqueness, and same email', function () {
    Mail::fake();

    User::factory()->internalAdmin()->create(['email' => 'taken@example.test']);
    $user = User::factory()->internalAdmin()->create([
        'email' => 'current-email@example.test',
        'password' => 'secret-password',
    ]);

    $cases = [
        [['email' => 'valid-new@example.test', 'current_password' => 'wrong-password'], 'current_password'],
        [['email' => 'taken@example.test', 'current_password' => 'secret-password'], 'email'],
        [['email' => 'current-email@example.test', 'current_password' => 'secret-password'], 'email'],
    ];

    foreach ($cases as [$payload, $errorKey]) {
        $this->actingAs($user)
            ->withSession(fullSessionForEmailChange())
            ->from('/account/security')
            ->put('/account/email', $payload)
            ->assertRedirect('/account/security')
            ->assertSessionHasErrors($errorKey);
    }

    expect(EmailChangeRequest::count())->toBe(0);
    Mail::assertNothingQueued();
});

test('verifying email change updates email atomically, invalidates sessions, and notifies old email', function () {
    Mail::fake();

    $user = User::factory()->internalAdmin()->create([
        'email' => 'old-change@example.test',
        'password' => 'secret-password',
        'remember_token' => 'remember-token',
    ]);

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->put('/account/email', [
            'email' => 'new-change@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertRedirect('/account/security');

    $token = null;
    Mail::assertQueued(VerifyNewEmailMail::class, function (VerifyNewEmailMail $mail) use (&$token): bool {
        if (! $mail->hasTo('new-change@example.test')) {
            return false;
        }

        $parts = explode('/', (string) parse_url($mail->verificationUrl, PHP_URL_PATH));
        $token = end($parts);

        return true;
    });

    expect($token)->not->toBeNull();

    DB::table('password_reset_tokens')->insert([
        ['email' => 'old-change@example.test', 'token' => 'old', 'created_at' => now()],
        ['email' => 'new-change@example.test', 'token' => 'new', 'created_at' => now()],
    ]);

    $this->get('/account/email/verify/'.$token)
        ->assertRedirect('/login')
        ->assertSessionHas('status', 'Email berhasil diubah. Silakan masuk dengan email baru Anda.');

    $this->assertGuest();
    $user->refresh();

    expect($user->email)->toBe('new-change@example.test');
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->remember_token)->not->toBe('remember-token');
    expect(EmailChangeRequest::first()->consumed_at)->not->toBeNull();
    expect(DB::table('password_reset_tokens')->whereIn('email', ['old-change@example.test', 'new-change@example.test'])->count())->toBe(0);
    expect(SecurityEvent::where('event', 'auth.email.changed')->where('user_id', $user->id)->exists())->toBeTrue();

    Mail::assertQueued(EmailChangedNoticeMail::class, fn (EmailChangedNoticeMail $mail) => $mail->hasTo('old-change@example.test'));

    $this->get('/account/email/verify/'.$token)->assertRedirect('/login')->assertSessionHas('error');
    expect($user->fresh()->email)->toBe('new-change@example.test');
});

test('expired or invalid email change token is rejected', function () {
    Mail::fake();

    $user = User::factory()->internalAdmin()->create([
        'email' => 'old-expired@example.test',
        'password' => 'secret-password',
    ]);

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->put('/account/email', [
            'email' => 'new-expired@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertRedirect('/account/security');

    $token = null;
    Mail::assertQueued(VerifyNewEmailMail::class, function (VerifyNewEmailMail $mail) use (&$token): bool {
        $parts = explode('/', (string) parse_url($mail->verificationUrl, PHP_URL_PATH));
        $token = end($parts);

        return true;
    });

    EmailChangeRequest::query()->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->get('/account/email/verify/'.$token)
        ->assertRedirect('/account/security')
        ->assertSessionHas('error');

    expect($user->fresh()->email)->toBe('old-expired@example.test');

    $this->get('/account/email/verify/not-a-valid-token')
        ->assertRedirect('/account/security')
        ->assertSessionHas('error');
});

test('email change request is rate limited', function () {
    Mail::fake();
    config(['dashboard.rate_limits.email_change_request.attempts' => 1]);

    $user = User::factory()->internalAdmin()->create([
        'email' => 'limited-change@example.test',
        'password' => 'secret-password',
    ]);

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->put('/account/email', [
            'email' => 'limited-new-one@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertRedirect('/account/security');

    $this->actingAs($user)
        ->withSession(fullSessionForEmailChange())
        ->put('/account/email', [
            'email' => 'limited-new-two@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertStatus(429)
        ->assertSee('Terlalu banyak permintaan perubahan email');
});
