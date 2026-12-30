<?php

use App\Mail\MfaCodeMail;
use App\Mail\ResetPasswordMail;
use App\Models\MfaChallenge;
use App\Models\SandboxUserLink;
use App\Models\SsoOutboxEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    GatewayKeys::configure();
    Http::preventStrayRequests();
});

function createSandboxLinkedAuthUserForTest(User $user, int $productionUserId = 123): SandboxUserLink
{
    return SandboxUserLink::query()->create([
        'production_user_id' => $productionUserId,
        'production_organization_id' => 10,
        'sandbox_user_id' => $user->id,
        'last_synced_at' => now(),
    ]);
}

/**
 * @return array<string, mixed>
 */
function sandboxAuthFullLoginSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

function fakeSandboxAuthOrganizationProfile(): void
{
    Http::fake([
        'http://gateway.test/api/portal/organization' => Http::response([
            'data' => [
                'id' => 10,
                'name' => 'Org Sandbox',
                'status' => 'active',
                'code_referal' => '123456',
            ],
        ], 200),
    ]);
}

test('linked sandbox owner logs in with mirrored production password and completes email OTP MFA', function (): void {
    Mail::fake();
    config([
        'session.cookie' => 'sandbox_payment_dashboard_session',
        'session.domain' => null,
        'session.secure' => true,
        'session.http_only' => true,
    ]);

    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-owner@example.test',
        'password' => 'production-password',
    ]);
    createSandboxLinkedAuthUserForTest($user);

    $this->post('/login', [
        'email' => 'linked-owner@example.test',
        'password' => 'production-password',
    ])->assertRedirect('/mfa');

    $this->assertAuthenticatedAs($user);
    expect(session('auth.mfa_pending'))->toBe($user->id)
        ->and(session('auth.full_login_at'))->toBeNull()
        ->and(MfaChallenge::query()->where('user_id', $user->id)->count())->toBe(1);

    $challenge = MfaChallenge::query()->where('user_id', $user->id)->firstOrFail();
    $code = null;

    Mail::assertQueued(MfaCodeMail::class, function (MfaCodeMail $mail) use (&$code, $user): bool {
        if (! $mail->hasTo($user->email)) {
            return false;
        }

        $code = $mail->code;

        return true;
    });

    expect($challenge->channel)->toBe('email')
        ->and($challenge->code_hash)->not->toBe($code)
        ->and($code)->toMatch('/^\d{6}$/');

    $verify = $this->post('/mfa/verify', ['code' => $code]);

    $verify->assertRedirect('/portal/dashboard');
    $this->assertAuthenticatedAs($user);
    expect(session('auth.full_login_at'))->not->toBeNull()
        ->and(session('auth.mfa_pending'))->toBeNull()
        ->and($challenge->fresh()->consumed_at)->not->toBeNull();

    $cookie = $verify->getCookie('sandbox_payment_dashboard_session', false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->getDomain())->toBeNull()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->isHttpOnly())->toBeTrue();
});

test('linked sandbox account rejects wrong password and inactive account', function (): void {
    Mail::fake();
    $active = User::factory()->externalOwner(10)->create([
        'email' => 'linked-active@example.test',
        'password' => 'production-password',
    ]);
    createSandboxLinkedAuthUserForTest($active, 123);

    $inactive = User::factory()->externalOwner(10)->inactive()->create([
        'email' => 'linked-inactive@example.test',
        'password' => 'production-password',
    ]);
    createSandboxLinkedAuthUserForTest($inactive, 124);

    $this->from('/login')->post('/login', [
        'email' => 'linked-active@example.test',
        'password' => 'wrong-password',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(MfaChallenge::query()->count())->toBe(0);

    $this->from('/login')->post('/login', [
        'email' => 'linked-inactive@example.test',
        'password' => 'production-password',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(MfaChallenge::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('linked sandbox account without email_verified_at is treated as verified on direct login', function (): void {
    Mail::fake();
    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-unverified@example.test',
        'password' => 'production-password',
        'email_verified_at' => null,
    ]);
    createSandboxLinkedAuthUserForTest($user);

    $this->post('/login', [
        'email' => 'linked-unverified@example.test',
        'password' => 'production-password',
    ])->assertRedirect('/mfa');

    expect($user->fresh()->email_verified_at)->not->toBeNull()
        ->and(MfaChallenge::query()->where('user_id', $user->id)->count())->toBe(1);

    Mail::assertQueued(MfaCodeMail::class, fn (MfaCodeMail $mail) => $mail->hasTo($user->email));
});

test('linked sandbox account password change is blocked and directed to Portal Production', function (): void {
    fakeSandboxAuthOrganizationProfile();
    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-change-password@example.test',
        'password' => 'production-password',
    ]);
    $oldHash = (string) $user->getRawOriginal('password');
    createSandboxLinkedAuthUserForTest($user);

    $this->actingAs($user)
        ->withSession(sandboxAuthFullLoginSession())
        ->get('/account/security')
        ->assertOk()
        ->assertSee('Portal Production')
        ->assertDontSee('Simpan Password');

    $this->actingAs($user)
        ->withSession(sandboxAuthFullLoginSession())
        ->put('/account/password', [
            'current_password' => 'production-password',
            'password' => 'new-sandbox-password',
            'password_confirmation' => 'new-sandbox-password',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHas('error')
        ->assertSessionHasErrors('password');

    expect((string) session('error'))->toContain('Portal Production')
        ->and($user->fresh()->getRawOriginal('password'))->toBe($oldHash)
        ->and(Hash::check('production-password', (string) $user->fresh()->password))->toBeTrue()
        ->and(SsoOutboxEvent::query()->count())->toBe(0);
});

test('linked sandbox account password reset request is rejected without token or email', function (): void {
    Mail::fake();
    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-reset@example.test',
        'password' => 'production-password',
    ]);
    createSandboxLinkedAuthUserForTest($user);

    $response = $this->from('/password/reset')->post('/password/email', [
        'email' => 'linked-reset@example.test',
    ]);

    $response->assertRedirect('/password/reset')
        ->assertSessionHas('error')
        ->assertSessionHasErrors('email');

    expect((string) session('error'))->toContain('Portal Production')
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(0)
        ->and(Hash::check('production-password', (string) $user->fresh()->password))->toBeTrue();

    Mail::assertNothingQueued();
});

test('linked sandbox account password reset submit is rejected even with a valid token', function (): void {
    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-reset-submit@example.test',
        'password' => 'production-password',
    ]);
    $oldHash = (string) $user->getRawOriginal('password');
    createSandboxLinkedAuthUserForTest($user);
    $token = Password::broker()->createToken($user);

    $response = $this->from('/password/reset/'.$token)->post('/password/reset', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-sandbox-password',
        'password_confirmation' => 'new-sandbox-password',
    ]);

    $response->assertRedirect('/password/reset/'.$token)
        ->assertSessionHas('error')
        ->assertSessionHasErrors('email');

    expect((string) session('error'))->toContain('Portal Production')
        ->and($user->fresh()->getRawOriginal('password'))->toBe($oldHash)
        ->and(Hash::check('production-password', (string) $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('new-sandbox-password', (string) $user->fresh()->password))->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->count())->toBe(1);
});

test('linked account reset form and sandbox forgot password page direct users to Portal Production', function (): void {
    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
    ]);
    $user = User::factory()->externalOwner(10)->create([
        'email' => 'linked-reset-form@example.test',
        'password' => 'production-password',
    ]);
    createSandboxLinkedAuthUserForTest($user);

    $this->get('/password/reset')
        ->assertOk()
        ->assertSee('Portal Production');

    $this->get('/password/reset/sample-token?email='.urlencode($user->email))
        ->assertOk()
        ->assertSee('Portal Production')
        ->assertDontSee(route('password.update'));
});

test('non-linked sandbox platform admin can still reset password locally', function (): void {
    Mail::fake();
    $admin = User::factory()->internalSuperAdmin()->create([
        'email' => 'sandbox-platform-admin@example.test',
        'password' => 'old-local-password',
    ]);

    $this->from('/password/reset')->post('/password/email', [
        'email' => $admin->email,
    ])->assertRedirect('/password/reset')
        ->assertSessionHas('status', 'Jika email terdaftar, link reset password telah dikirim ke email Anda.');

    expect(DB::table('password_reset_tokens')->where('email', $admin->email)->exists())->toBeTrue();

    $token = null;

    Mail::assertQueued(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$token, $admin): bool {
        if (! $mail->hasTo($admin->email)) {
            return false;
        }

        $parts = explode('/', (string) parse_url($mail->resetUrl, PHP_URL_PATH));
        $token = end($parts);

        return true;
    });

    expect($token)->not->toBeNull();

    $this->post('/password/reset', [
        'token' => $token,
        'email' => $admin->email,
        'password' => 'new-local-password',
        'password_confirmation' => 'new-local-password',
    ])->assertRedirect('/login')
        ->assertSessionHas('status', 'Password berhasil diperbarui. Silakan masuk kembali.');

    expect(Hash::check('new-local-password', (string) $admin->fresh()->password))->toBeTrue()
        ->and(Hash::check('old-local-password', (string) $admin->fresh()->password))->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $admin->email)->count())->toBe(0);
});

test('non-linked platform admin can still see and use local password change', function (): void {
    $admin = User::factory()->internalSuperAdmin()->create([
        'password' => 'old-local-password',
    ]);

    $this->actingAs($admin)
        ->withSession(sandboxAuthFullLoginSession())
        ->get('/account/security')
        ->assertOk()
        ->assertSee('Simpan Password')
        ->assertDontSee('Akun ini tertaut ke Portal Production.');

    $this->actingAs($admin)
        ->withSession(sandboxAuthFullLoginSession())
        ->put('/account/password', [
            'current_password' => 'old-local-password',
            'password' => 'new-local-password',
            'password_confirmation' => 'new-local-password',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHas('status');

    expect(Hash::check('new-local-password', (string) $admin->fresh()->password))->toBeTrue();
});
