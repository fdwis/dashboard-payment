<?php

use App\Models\User;
use App\Support\RoleMatrix;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('full login middleware rejects guests and pending mfa sessions', function () {
    Route::middleware(['web', 'auth.full'])->get('/_test/protected', fn () => 'protected');

    $this->get('/_test/protected')->assertRedirect('/login');

    $user = User::factory()->internalAdmin()->create();

    $this->actingAs($user)
        ->withSession(['auth.mfa_pending' => $user->id])
        ->get('/_test/protected')
        ->assertRedirect('/mfa');

    $this->actingAs($user)
        ->withSession(['auth.mfa_pending' => $user->id, 'auth.full_login_at' => now()->toIso8601String()])
        ->get('/_test/protected')
        ->assertRedirect('/mfa');

    $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/_test/protected')
        ->assertOk()
        ->assertSee('protected');
});

test('full login middleware terminates invalid or inactive accounts', function () {
    Route::middleware(['web', 'auth.full'])->get('/_test/protected', fn () => 'protected');

    $inactive = User::factory()->internalAdmin()->inactive()->create();

    $this->actingAs($inactive)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/_test/protected')
        ->assertRedirect('/login');

    $this->assertGuest();

    $unverified = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($unverified)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/_test/protected')
        ->assertRedirect('/email/verify');

    $this->assertAuthenticatedAs($unverified);
});

test('internal and portal middleware isolate account areas and fail closed', function () {
    Route::middleware(['web', 'internal'])->get('/_test/internal-only', fn () => 'internal-ok');
    Route::middleware(['web', 'portal'])->get('/_test/portal-only', fn () => 'portal-ok');

    $staff = User::factory()->internalAdmin()->create();
    $owner = User::factory()->externalOwner(3)->create();

    $this->actingAs($staff)->get('/_test/internal-only')->assertOk();
    $this->actingAs($owner)->get('/_test/internal-only')->assertForbidden();

    $this->actingAs($owner)->get('/_test/portal-only')->assertOk();
    $this->actingAs($staff)->get('/_test/portal-only')->assertForbidden();

    $invalidInternal = User::factory()->create(['account_type' => 'internal', 'role' => 'unknown']);
    $invalidExternal = User::factory()->externalOwner(3)->create(['organization_id' => null]);

    $this->actingAs($invalidInternal)->get('/_test/internal-only')->assertForbidden();
    $this->actingAs($invalidExternal)->get('/_test/portal-only')->assertForbidden();
});

test('role middleware enforces capabilities and fail closed', function () {
    Route::middleware(['web', 'role:'.RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE])
        ->get('/_test/manage-organizations', fn () => 'ok');
    Route::middleware(['web', 'role:'.RoleMatrix::ADMIN_REFERRAL_VIEW])
        ->get('/_test/view-referral', fn () => 'ok');
    Route::middleware(['web', 'role:'.RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE])
        ->get('/_test/internal-role', fn () => 'ok');

    $staff = User::factory()->internalAdmin()->create();
    $superAdmin = User::factory()->internalSuperAdmin()->create();
    $root = User::factory()->internalSuperAdmin()->create();
    $owner = User::factory()->externalOwner(3)->create();

    $this->actingAs($superAdmin)->get('/_test/manage-organizations')->assertOk();
    $this->actingAs($staff)->get('/_test/manage-organizations')->assertForbidden();
    $this->actingAs($owner)->get('/_test/manage-organizations')->assertForbidden();

    $this->actingAs($staff)->get('/_test/view-referral')->assertOk();
    $this->actingAs($owner)->get('/_test/view-referral')->assertForbidden();

    config(['dashboard.root_user_ids' => [$root->id]]);

    $this->actingAs($root)->get('/_test/internal-role')->assertOk();
    $this->actingAs($superAdmin)->get('/_test/internal-role')->assertForbidden();
});

test('session middleware enforces idle and absolute timeouts and refreshes activity', function () {
    Route::middleware(['web', 'session.not-expired'])->get('/_test/session-check', fn () => 'ok');

    $user = User::factory()->internalAdmin()->create();

    $now = now();
    $response = $this->actingAs($user)
        ->withSession([
            'auth.full_login_at' => $now->copy()->subHours(7)->toIso8601String(),
            'auth.last_activity_at' => $now->copy()->subMinutes(29)->toIso8601String(),
        ])
        ->get('/_test/session-check');

    $response->assertOk();
    expect(session('auth.last_activity_at'))->toBe($now->toIso8601String());

    $this->actingAs($user)
        ->withSession([
            'auth.full_login_at' => $now->copy()->subMinutes(31)->toIso8601String(),
            'auth.last_activity_at' => $now->copy()->subMinutes(31)->toIso8601String(),
        ])
        ->get('/_test/session-check')
        ->assertRedirect('/login');

    $this->assertGuest();

    $this->actingAs($user)
        ->withSession([
            'auth.full_login_at' => $now->copy()->subMinutes(481)->toIso8601String(),
            'auth.last_activity_at' => $now->copy()->subMinute()->toIso8601String(),
        ])
        ->get('/_test/session-check')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('session middleware also expires idle pending mfa sessions', function () {
    Route::middleware(['web', 'session.not-expired'])->get('/_test/session-check', fn () => 'ok');

    $user = User::factory()->internalSuperAdmin()->create();

    $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => $user->id,
            'auth.last_activity_at' => now()->subMinutes(31)->toIso8601String(),
        ])
        ->get('/_test/session-check')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('security headers are added to responses', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $csp = $response->headers->get('Content-Security-Policy');

    expect($csp)->toContain("default-src 'self'");
    expect($csp)->toContain("frame-ancestors 'none'");
    expect($csp)->toContain("object-src 'none'");
    expect($csp)->toContain("base-uri 'self'");
    expect($csp)->toContain("form-action 'self'; frame-ancestors 'none'");
});

test('security headers allow the handoff origin in form-action', function (string $url, string $expectedOrigin): void {
    Route::get('/_test/csp-form-action', function (Request $request) use ($url) {
        $request->attributes->set('dashboard.csp_form_action_url', $url);

        return 'ok';
    });

    $response = $this->get('/_test/csp-form-action');

    $response->assertOk();

    expect((string) $response->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self' ".$expectedOrigin."; frame-ancestors 'none'");
})->with([
    'https default port' => ['https://sandbox-portal.example/auth/handoff', 'https://sandbox-portal.example'],
    'http explicit port' => ['http://dashboard-payment-sandbox.test:8080/auth/handoff', 'http://dashboard-payment-sandbox.test:8080'],
]);

test('security headers ignore invalid handoff form-action urls', function (string $url): void {
    Route::get('/_test/csp-form-action', function (Request $request) use ($url) {
        $request->attributes->set('dashboard.csp_form_action_url', $url);

        return 'ok';
    });

    $response = $this->get('/_test/csp-form-action');

    $response->assertOk();

    expect((string) $response->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self'; frame-ancestors 'none'")
        ->not->toContain('sandbox-portal');
})->with([
    'javascript scheme' => ['javascript:alert(1)'],
    'missing host' => ['https:///auth/handoff'],
    'host with directive injection' => ['https://sandbox-portal.example; script-src *'],
    'host with whitespace' => ['https://sandbox portal.example/auth/handoff'],
]);

test('root route redirects authenticated users by account type and login state', function () {
    $staff = User::factory()->internalAdmin()->create();

    $this->actingAs($staff)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/')
        ->assertRedirect('/admin/dashboard');

    $owner = User::factory()->externalOwner(5)->create();

    $this->actingAs($owner)
        ->withSession([
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/')
        ->assertRedirect('/portal/dashboard');

    $this->actingAs($staff)
        ->withSession(['auth.mfa_pending' => $staff->id])
        ->get('/')
        ->assertRedirect('/mfa');
});

test('middleware aliases are registered', function () {
    $aliases = app(Kernel::class)->getMiddlewareAliases();

    expect($aliases)->toHaveKeys([
        'security.headers',
        'session.not-expired',
        'auth.full',
        'internal',
        'portal',
        'role',
    ]);
});
