<?php

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('authenticated user can logout and session is invalidated', function () {
    $user = User::factory()->internalAdmin()->create([
        'remember_token' => 'remember-token-value',
        'password' => 'secret-password',
    ]);

    $response = $this->actingAs($user)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->post('/logout');

    $response->assertRedirect('/login');
    $response->assertSessionHas('status', 'Anda telah keluar.');
    $this->assertGuest();
    expect(session('auth.full_login_at'))->toBeNull();
    expect($user->fresh()->remember_token)->toBeNull();
    expect(SecurityEvent::where('event', 'auth.logout')->where('user_id', $user->id)->exists())->toBeTrue();
    $response->assertCookieExpired((string) config('session.cookie'));
});

test('guest cannot access logout route', function () {
    $this->post('/logout')->assertRedirect('/login');
});

test('pending verification user can logout', function () {
    $user = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->post('/logout')
        ->assertRedirect('/login');

    $this->assertGuest();
    expect(SecurityEvent::where('event', 'auth.logout')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('password remains valid after logout does not alter credentials', function () {
    $user = User::factory()->internalAdmin()->create([
        'password' => 'secret-password',
    ]);

    $this->actingAs($user)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->post('/logout');

    expect(Hash::check('secret-password', $user->fresh()->password))->toBeTrue();
});
