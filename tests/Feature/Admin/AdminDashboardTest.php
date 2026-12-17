<?php

use App\Models\User;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('admin area requires full internal login', function () {
    $this->get('/admin/dashboard')->assertRedirect('/login');

    $owner = User::factory()->externalOwner(3)->create();
    $this->actingAs($owner)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/admin/dashboard')
        ->assertForbidden();
});

test('internal staff and super admin can open dashboard with role based navigation', function () {
    $this->actingAsFullAdmin('staff', ['name' => '<b>Staff</b>']);

    $staffResponse = $this->get('/admin/dashboard')->assertOk();
    $staffResponse->assertSee('Dashboard Internal');
    $staffResponse->assertSee('&lt;b&gt;Staff&lt;/b&gt;', false);
    $staffResponse->assertSee('Referral Parent');
    $staffResponse->assertDontSee(route('admin.organizations.index'));
    $staffResponse->assertDontSee(route('admin.oauth-clients.index'));
    $staffResponse->assertDontSee(route('admin.internal-users.index'));

    $this->actingAsFullAdmin('super-admin');

    $superResponse = $this->get('/admin/dashboard')->assertOk();
    $superResponse->assertSee(route('admin.organizations.index'));
    $superResponse->assertSee(route('admin.oauth-clients.index'));
    $superResponse->assertDontSee(route('admin.internal-users.index'));
});

test('developer root sees internal role menu and link', function () {
    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);

    $response = $this->get('/admin/dashboard')->assertOk();
    $response->assertSee(route('admin.internal-users.index'));
    $response->assertSeeText('User Internal & Role');
});
