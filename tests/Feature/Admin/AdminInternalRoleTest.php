<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('internal role page and update are restricted to developer root', function () {
    Http::fake();
    $this->actingAsFullAdmin('super-admin');
    $target = User::factory()->internalAdmin()->create();

    $this->get('/admin/internal-users')->assertForbidden();
    $this->patch('/admin/users/'.$target->id.'/role', ['role' => 'admin'])->assertForbidden();

    Http::assertNothingSent();
});

test('developer root can list internal users and grant or revoke admin role', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET') {
            return Http::response([
                'data' => [
                    ['id' => 20, 'name' => 'Admin Staff', 'email' => 'staff@example.test', 'role' => 'admin', 'status' => 'active'],
                ],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);
    $target = User::factory()->internalAdmin()->create();

    $this->get('/admin/internal-users?search=Admin')->assertOk()->assertSee('Admin Staff');
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/users?search=Admin&account_type=internal');

    $this->from('/admin/internal-users')
        ->patch('/admin/users/'.$target->id.'/role', ['role' => 'admin'])
        ->assertRedirect('/admin/internal-users')
        ->assertSessionHas('status', 'Role admin berhasil diberikan.');

    $grant = $recorded[1];
    expect($grant->method())->toBe('PATCH');
    expect($grant->url())->toBe('http://gateway.test/api/admin/users/'.$target->id.'/role');
    expect(json_decode($grant->body(), true))->toBe(['role' => 'admin']);

    $this->from('/admin/internal-users')
        ->patch('/admin/users/'.$target->id.'/role', ['role' => ''])
        ->assertRedirect('/admin/internal-users')
        ->assertSessionHas('status', 'Role admin berhasil dicabut.');

    expect(json_decode($recorded[2]->body(), true))->toBe(['role' => null]);
});

test('internal role update rejects protected targets invalid assignments and extra fields', function () {
    Http::fake();
    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);

    $staff = User::factory()->internalAdmin()->create();
    $superAdmin = User::factory()->internalSuperAdmin()->create();
    $external = User::factory()->externalOwner(2)->create();

    $this->patch('/admin/users/'.$root->id.'/role', ['role' => 'admin'])->assertForbidden();
    $this->patch('/admin/users/'.$superAdmin->id.'/role', ['role' => 'admin'])->assertForbidden();
    $this->patch('/admin/users/'.$external->id.'/role', ['role' => 'admin'])->assertForbidden();

    $this->from('/admin/internal-users')
        ->patch('/admin/users/'.$staff->id.'/role', ['role' => 'super-admin'])
        ->assertSessionHasErrors('role');

    $this->from('/admin/internal-users')
        ->patch('/admin/users/'.$staff->id.'/role', ['role' => 'admin', 'extra' => 'value'])
        ->assertSessionHasErrors('role');

    Http::assertNothingSent();
});
