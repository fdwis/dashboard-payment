<?php

use App\Models\MfaChallenge;
use App\Models\User;
use App\Services\Auth\SessionSecurityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('full login middleware separates pending mfa, unverified, and full sessions', function () {
    Route::middleware(['web', 'session.not-expired', 'auth.full'])->get('/_test/full', fn () => 'full-ok');

    $pending = User::factory()->externalOwner(2)->create();

    $this->actingAs($pending)
        ->withSession(['auth.mfa_pending' => $pending->id])
        ->get('/_test/full')
        ->assertRedirect('/mfa');

    $unverified = User::factory()->externalOwner(2)->unverified()->create();

    $this->actingAs($unverified)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/_test/full')
        ->assertRedirect('/email/verify');

    $full = User::factory()->externalOwner(2)->create();

    $this->actingAs($full)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/_test/full')
        ->assertOk()
        ->assertSee('full-ok');
});

test('account security route requires full verified login', function () {
    $this->get('/account/security')->assertRedirect('/login');

    $pending = User::factory()->internalSuperAdmin()->create();

    $this->actingAs($pending)
        ->withSession(['auth.mfa_pending' => $pending->id])
        ->get('/account/security')
        ->assertRedirect('/mfa');

    $unverified = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($unverified)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/account/security')
        ->assertRedirect('/email/verify');

    $verified = User::factory()->internalAdmin()->create();

    $this->actingAs($verified)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/account/security')
        ->assertOk()
        ->assertSee('Keamanan Akun');
});

test('mfa page is accessible only for pending privileged session and reflects cooldown', function () {
    $user = User::factory()->internalSuperAdmin()->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->get('/mfa')
        ->assertRedirect('/login');

    MfaChallenge::factory()->create([
        'user_id' => $user->id,
        'last_sent_at' => now(),
        'attempts' => 0,
    ]);

    $response = $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => $user->id,
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/mfa');

    $response->assertOk()
        ->assertSee('Verifikasi OTP')
        ->assertSee('autocomplete="one-time-code"', false)
        ->assertSee('data-mfa-resend', false)
        ->assertSee('maxlength="6"', false)
        ->assertSee('Keluar')
        ->assertSee('disabled', false);
});

test('session security service clears remember token and invalidates selected sessions', function () {
    config(['session.driver' => 'database']);
    $service = app(SessionSecurityService::class);
    $user = User::factory()->internalAdmin()->create(['remember_token' => 'remember-value']);

    $insertSession = function (string $id, int $userId): void {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);
    };

    $insertSession('current-session', $user->id);
    $insertSession('other-session-1', $user->id);
    $insertSession('other-session-2', $user->id);

    expect($service->invalidateOtherSessions($user, 'current-session'))->toBe(2);
    expect(DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all())->toBe(['current-session']);

    $insertSession('other-session-3', $user->id);
    expect($service->invalidateAllSessions($user))->toBe(2);
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    $service->clearRememberToken($user);
    expect($user->fresh()->remember_token)->toBeNull();
});

test('mfa resend only sends for pending session', function () {
    $user = User::factory()->externalOwner(3)->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->post('/mfa/resend')
        ->assertRedirect('/login');

    expect(MfaChallenge::where('user_id', $user->id)->count())->toBe(0);
});
