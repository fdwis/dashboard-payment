<?php

use App\Mail\MfaCodeMail;
use App\Models\SandboxUserLink;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
    ]);
});

test('sandbox platform admin command creates separate internal super admin not linked to production', function (): void {
    $exitCode = $this->artisan('sandbox:create-platform-admin', [
        '--name' => 'Platform Admin Sandbox',
        '--email' => 'platform-admin-sandbox@example.test',
        '--password' => 'separate-initial-password',
    ])->assertSuccessful()->run();

    expect($exitCode)->toBe(0);

    $user = User::query()->where('email', 'platform-admin-sandbox@example.test')->firstOrFail();

    expect($user->name)->toBe('Platform Admin Sandbox')
        ->and($user->account_type)->toBe(User::ACCOUNT_TYPE_INTERNAL)
        ->and($user->role)->toBe(User::ROLE_SUPER_ADMIN)
        ->and($user->status)->toBe(User::STATUS_ACTIVE)
        ->and($user->organization_id)->toBeNull()
        ->and($user->organization_role)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('separate-initial-password', (string) $user->getRawOriginal('password')))->toBeTrue()
        ->and(SandboxUserLink::query()->where('sandbox_user_id', $user->id)->exists())->toBeFalse();
});

test('sandbox platform admin command generates a random password when not provided and prints it once', function (): void {
    $exitCode = Artisan::call('sandbox:create-platform-admin', [
        '--email' => 'generated-admin@example.test',
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('PLATFORM_ADMIN_EMAIL=generated-admin@example.test')
        ->and(preg_match('/^PLATFORM_ADMIN_PASSWORD=(.+)$/m', $output, $matches))->toBe(1);

    $password = trim($matches[1]);
    $user = User::query()->where('email', 'generated-admin@example.test')->firstOrFail();

    expect(strlen($password))->toBeGreaterThanOrEqual(16)
        ->and(Hash::check($password, (string) $user->getRawOriginal('password')))->toBeTrue();
});

test('sandbox platform admin command rejects production local staging and missing email or duplicates', function (): void {
    $existing = User::factory()->internalAdmin()->create([
        'email' => 'existing-admin@example.test',
    ]);

    $this->artisan('sandbox:create-platform-admin', [
        '--email' => 'existing-admin@example.test',
        '--password' => 'separate-initial-password',
    ])->assertFailed();

    expect(User::query()->where('email', 'existing-admin@example.test')->count())->toBe(1)
        ->and(User::query()->find($existing->id)->role)->toBe(User::ROLE_ADMIN);

    $this->artisan('sandbox:create-platform-admin', [])
        ->expectsOutputToContain('Email wajib diisi')
        ->assertExitCode(2);

    foreach (['production', 'local', 'staging'] as $environment) {
        $this->app['env'] = $environment;
        config([
            'app.env' => $environment,
            'sandbox_environment.environment.name' => $environment,
            'sandbox_environment.environment.is_sandbox' => false,
        ]);

        $this->artisan('sandbox:create-platform-admin', [
            '--email' => 'blocked-'.$environment.'@example.test',
            '--password' => 'separate-initial-password',
        ])->expectsOutputToContain('hanya dapat dijalankan di environment sandbox')
            ->assertExitCode(2);

        expect(User::query()->where('email', 'blocked-'.$environment.'@example.test')->exists())->toBeFalse();
    }
});

test('sandbox platform admin can login with MFA, access Sandbox Links, and cannot access portal client', function (): void {
    Mail::fake();
    config([
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => GatewayKeys::pair()['private']],
    ]);

    $this->artisan('sandbox:create-platform-admin', [
        '--email' => 'login-admin@example.test',
        '--password' => 'separate-initial-password',
    ])->assertSuccessful();

    $user = User::query()->where('email', 'login-admin@example.test')->firstOrFail();

    $this->post('/login', [
        'email' => 'login-admin@example.test',
        'password' => 'separate-initial-password',
    ])->assertRedirect('/mfa');

    $code = null;
    Mail::assertQueued(MfaCodeMail::class, function (MfaCodeMail $mail) use (&$code, $user): bool {
        if (! $mail->hasTo($user->email)) {
            return false;
        }

        $code = $mail->code;

        return true;
    });

    $this->post('/mfa/verify', ['code' => $code])->assertRedirect('/admin/dashboard');
    $this->assertAuthenticatedAs($user);

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Dashboard Internal')
        ->assertSee('Sandbox Links');
    $this->get('/admin/sandbox-links')->assertOk();
    $this->get('/portal/dashboard')->assertForbidden();
});
