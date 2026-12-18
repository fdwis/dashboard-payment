<?php

use App\Models\MfaChallenge;
use App\Models\User;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('auth pages render the able pro v1 shell without unsupported features', function () {
    $login = $this->get('/login')->assertOk();

    $login->assertSee('auth-main', false);
    $login->assertSee('auth-wrapper v1', false);
    $login->assertSee('name="email"', false);
    $login->assertSee('name="password"', false);
    $login->assertSee('Lupa Password?');
    $login->assertDontSee('Sign In with Facebook');
    $login->assertDontSee('Create Account');
    $login->assertDontSee('Remember me');

    $forgot = $this->get(route('password.request'))->assertOk();
    $forgot->assertSee('auth-wrapper v1', false);
    $forgot->assertSee('Kembali ke Login');
    $forgot->assertSee('name="email"', false);

    $reset = $this->get('/password/reset/sample-token?email=user%40example.test')->assertOk();
    $reset->assertSee('auth-wrapper v1', false);
    $reset->assertSee('name="email"', false);
    $reset->assertSee('name="password"', false);
    $reset->assertSee('name="password_confirmation"', false);
    $reset->assertSee('Konfirmasi Password Baru');
});

test('code verification page renders six accessible otp boxes with a single fallback field', function () {
    $user = User::factory()->internalSuperAdmin()->create();
    MfaChallenge::factory()->create([
        'user_id' => $user->id,
        'channel' => 'email',
        'expires_at' => now()->addMinutes(5),
        'last_sent_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['auth.mfa_pending' => $user->id])
        ->get('/mfa')
        ->assertOk();

    $html = $response->getContent();

    expect($html)->toContain('auth-wrapper v1');
    expect($html)->toContain('data-otp-group');
    expect($html)->toContain('data-otp-fallback');
    expect($html)->toContain('name="code"');
    expect(preg_match_all('/<input[^>]*data-otp-box(?:\s|>)/', $html))->toBe(6);
    expect($html)->toContain('aria-label="Digit OTP 6"');
    expect($html)->toContain('autocomplete="one-time-code"');
    expect($html)->toContain('Kirim ulang kode');
});

test('app shell renders the agreed theme settings and real navigation only', function () {
    $user = User::factory()->internalSuperAdmin()->create();

    $response = $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/admin/dashboard')
        ->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('class="pc-sidebar"');
    expect($html)->toContain('class="pc-header"');
    expect($html)->toContain('class="pc-footer"');
    expect($html)->toContain('id="offcanvas_pc_layout"');
    expect($html)->toContain('role="group" aria-label="Theme Mode"');
    expect($html)->toContain('role="group" aria-label="Theme Contrast"');
    expect($html)->toContain('data-theme-mode="light"');
    expect($html)->toContain('data-theme-mode="dark"');
    expect($html)->toContain('data-theme-mode="default"');
    expect($html)->toContain('data-theme-contrast="true"');
    expect($html)->toContain('data-theme-contrast="false"');
    expect($html)->toContain('ph-duotone ph-cpu');
    expect($html)->not->toContain('Custom Theme');
    expect($html)->not->toContain('Sidebar Caption');
    expect($html)->not->toContain('Layout Width');
    expect($html)->not->toContain('dropdown-notification');
    expect($html)->not->toContain('pc-h-badge');
    expect($html)->not->toContain('form-search');
});
