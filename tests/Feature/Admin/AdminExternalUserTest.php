<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('external user management routes require internal super admin', function () {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/organizations/1/users')->assertForbidden();
    $this->post('/admin/organizations/1/users', [])->assertForbidden();
    $this->get('/admin/organizations/1/users/2')->assertForbidden();
    $this->patch('/admin/users/2/status', ['status' => 'inactive'])->assertForbidden();

    Http::assertNothingSent();
});

test('external user list create and detail send expected payloads', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/users/2')) {
            return Http::response(['data' => ['id' => 2, 'name' => 'User Satu', 'email' => 'user@example.test', 'organization_role' => 'member', 'status' => 'active']], 200);
        }

        if ($request->method() === 'GET') {
            return Http::response([
                'data' => [['id' => 2, 'name' => 'User Satu', 'email' => 'user@example.test', 'organization_role' => 'member', 'status' => 'active', 'email_verified_at' => null]],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => ['id' => 9]], 201);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/organizations/1/users?search=user')->assertOk()->assertSee('User Satu');
    $this->get('/admin/organizations/1/users/2')->assertOk()->assertSee('Detail User Eksternal')->assertSee('user@example.test');

    $this->get('/admin/organizations/1/users/create')->assertOk()->assertSee('Tambah User Eksternal');

    $this->post('/admin/organizations/1/users', [
        'name' => 'User Baru',
        'email' => 'baru@example.test',
        'organization_role' => 'admin',
        'password' => 'password-awal-123',
        'password_confirmation' => 'password-awal-123',
    ])->assertRedirect('/admin/organizations/1/users/9');

    $createRequest = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'POST');
    expect($createRequest)->not->toBeNull();
    expect($createRequest->url())->toBe('http://gateway.test/api/admin/organizations/1/users');
    expect(json_decode($createRequest->body(), true))->toBe([
        'name' => 'User Baru',
        'email' => 'baru@example.test',
        'organization_role' => 'admin',
        'password' => 'password-awal-123',
    ]);
});

test('external user create validates fields and does not flash password on error', function () {
    Http::fake();
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/organizations/1/users/create')
        ->post('/admin/organizations/1/users', [
            'name' => '',
            'email' => 'not-an-email',
            'organization_role' => 'super-admin',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
        ->assertRedirect('/admin/organizations/1/users/create')
        ->assertSessionHasErrors(['name', 'email', 'organization_role', 'password']);

    Http::assertNothingSent();
});

test('external user status updates and rejects root or internal targets', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $external = User::factory()->externalMember(4)->create();
    $internal = User::factory()->internalAdmin()->create();

    $this->from('/admin/organizations/4/users')
        ->patch('/admin/users/'.$external->id.'/status', ['status' => 'inactive'])
        ->assertRedirect('/admin/organizations/4/users')
        ->assertSessionHas('status', 'User eksternal berhasil dinonaktifkan.');

    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/users/'.$external->id.'/status');
    expect(json_decode($recorded[0]->body(), true))->toBe(['status' => 'inactive']);

    $this->patch('/admin/users/'.$internal->id.'/status', ['status' => 'inactive'])->assertForbidden();

    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);
    $this->patch('/admin/users/'.$root->id.'/status', ['status' => 'inactive'])->assertForbidden();

    expect($recorded)->toHaveCount(1);

    $this->patch('/admin/users/'.$external->id.'/status', ['status' => 'invalid'])->assertSessionHasErrors('status');
});
