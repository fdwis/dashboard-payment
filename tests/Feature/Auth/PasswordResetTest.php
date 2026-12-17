<?php

use App\Mail\ResetPasswordMail;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('password reset request always responds generically and sends mail only for active users', function () {
    Mail::fake();

    $active = User::factory()->internalAdmin()->create(['email' => 'reset-active@example.test']);
    $inactive = User::factory()->internalAdmin()->inactive()->create(['email' => 'reset-inactive@example.test']);

    $generic = 'Jika email terdaftar, link reset password telah dikirim ke email Anda.';

    $this->from('/password/reset')
        ->post('/password/email', ['email' => $active->email])
        ->assertRedirect('/password/reset')
        ->assertSessionHas('status', $generic);

    $row = DB::table('password_reset_tokens')->where('email', $active->email)->first();
    expect($row)->not->toBeNull();

    $token = null;
    Mail::assertQueued(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$token, $active): bool {
        if (! $mail->hasTo($active->email)) {
            return false;
        }

        $parts = explode('/', (string) parse_url($mail->resetUrl, PHP_URL_PATH));
        $token = end($parts);

        return true;
    });

    expect($token)->not->toBeNull();
    expect($row->token)->not->toBe($token);
    expect(Hash::check((string) $token, $row->token))->toBeTrue();
    expect(SecurityEvent::where('event', 'auth.password.reset_requested')->where('user_id', $active->id)->exists())->toBeTrue();

    Mail::fake();
    foreach (['missing-reset@example.test', $inactive->email] as $email) {
        $this->from('/password/reset')
            ->post('/password/email', ['email' => $email])
            ->assertRedirect('/password/reset')
            ->assertSessionHas('status', $generic);
    }

    Mail::assertNothingQueued();
    expect(DB::table('password_reset_tokens')->where('email', $inactive->email)->exists())->toBeFalse();
});

test('password reset form is available with token', function () {
    $this->get('/password/reset/sample-token?email=user%40example.test')
        ->assertOk()
        ->assertSee('Reset Password')
        ->assertSee('sample-token');
});

test('valid token resets password and invalidates sessions and tokens', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->internalAdmin()->create([
        'email' => 'reset-valid@example.test',
        'password' => 'old-password',
        'remember_token' => 'remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'reset-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Test Agent',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    $token = Password::broker()->createToken($user);

    $this->post('/password/reset', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])
        ->assertRedirect('/login')
        ->assertSessionHas('status', 'Password berhasil diperbarui. Silakan masuk kembali.');

    $user->refresh();

    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
    expect(Hash::check('old-password', $user->password))->toBeFalse();
    expect($user->remember_token)->toBeNull();
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0);
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    expect(SecurityEvent::where('event', 'auth.password.reset_completed')->where('user_id', $user->id)->exists())->toBeTrue();

    $this->from('/password/reset/'.$token)
        ->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'another-password-123',
            'password_confirmation' => 'another-password-123',
        ])
        ->assertSessionHasErrors('email');
});

test('expired or invalid reset token is rejected', function () {
    $user = User::factory()->internalAdmin()->create([
        'email' => 'reset-expired@example.test',
        'password' => 'old-password',
    ]);
    $token = Password::broker()->createToken($user);

    DB::table('password_reset_tokens')->where('email', $user->email)->update([
        'created_at' => now()->subMinutes(61),
    ]);

    $this->from('/password/reset/'.$token)->post('/password/reset', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertSessionHasErrors(['email' => 'Token reset password tidak valid atau sudah kedaluwarsa.']);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();

    $this->from('/password/reset/invalid')->post('/password/reset', [
        'token' => 'invalid',
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertSessionHasErrors('email');
});

test('password reset validates password rules', function () {
    $user = User::factory()->internalAdmin()->create(['email' => 'reset-validate@example.test']);
    $token = Password::broker()->createToken($user);

    $this->from('/password/reset/'.$token)->post('/password/reset', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});

test('password reset request is rate limited', function () {
    Mail::fake();
    config(['dashboard.rate_limits.password_reset_request.attempts' => 1]);
    $user = User::factory()->internalAdmin()->create(['email' => 'reset-limit@example.test']);

    $this->post('/password/email', ['email' => $user->email])->assertRedirect();
    $this->post('/password/email', ['email' => $user->email])
        ->assertStatus(429)
        ->assertSee('Terlalu banyak permintaan reset password');
});
