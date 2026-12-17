<?php

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function fullLoginSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

test('account security page requires full verified login', function () {
    $this->get('/account/security')->assertRedirect('/login');

    $pending = User::factory()->internalSuperAdmin()->create();

    $this->actingAs($pending)
        ->withSession(['auth.mfa_pending' => $pending->id])
        ->get('/account/security')
        ->assertRedirect('/mfa');

    $unverified = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($unverified)
        ->withSession(fullLoginSession())
        ->get('/account/security')
        ->assertRedirect('/email/verify');
});

test('full verified user can open account security page', function () {
    $user = User::factory()->internalAdmin()->create();

    $this->actingAs($user)
        ->withSession(fullLoginSession())
        ->get('/account/security')
        ->assertOk()
        ->assertSee('Keamanan Akun')
        ->assertSee('Ubah Password')
        ->assertSee('Ubah Email');
});

test('user can change password and other sessions are invalidated', function () {
    $user = User::factory()->internalAdmin()->create([
        'password' => 'old-password',
        'remember_token' => 'remember-token',
    ]);

    $this->actingAs($user)
        ->withSession(fullLoginSession())
        ->put('/account/password', [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHas('status', 'Password berhasil diperbarui. Sesi lain telah dikeluarkan.');

    $user->refresh();

    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
    expect(Hash::check('old-password', $user->password))->toBeFalse();
    expect($user->remember_token)->toBeNull();
    expect(session('auth.full_login_at'))->not->toBeNull();
    expect(SecurityEvent::where('event', 'auth.password.changed')->where('user_id', $user->id)->exists())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('change password rejects wrong current password and invalid new password', function () {
    $user = User::factory()->internalAdmin()->create([
        'password' => 'old-password',
    ]);

    $this->actingAs($user)
        ->withSession(fullLoginSession())
        ->from('/account/security')
        ->put('/account/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHasErrors(['current_password' => 'Password saat ini tidak sesuai.']);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();

    $this->actingAs($user)
        ->withSession(fullLoginSession())
        ->from('/account/security')
        ->put('/account/password', [
            'current_password' => 'old-password',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHasErrors(['password']);

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});
