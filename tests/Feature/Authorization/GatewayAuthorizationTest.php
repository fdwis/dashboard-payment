<?php

use App\Auth\GatewayUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    config([
        'database.connections.gateway_auth' => array_merge(config('database.connections.sqlite'), [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]),
    ]);
    DB::purge('gateway_auth');

    Schema::connection('gateway_auth')->create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('role')->nullable();
        $table->string('status');
    });

    Route::middleware(['web', 'auth', 'gateway.active', 'can:dashboard-operational'])
        ->get('/_authorization/operational', fn () => response('ok'));
    Route::middleware(['web', 'auth', 'gateway.active', 'can:manage-oauth-clients'])
        ->get('/_authorization/oauth-clients', fn () => response('ok'));
    Route::middleware(['web', 'auth', 'gateway.active', 'can:manage-user-roles'])
        ->get('/_authorization/user-roles', fn () => response('ok'));
    Route::middleware(['web', 'auth', 'gateway.active', 'can:manage-webhook-keys'])
        ->get('/_authorization/webhook-keys', fn () => response('ok'));
});

$createGatewayUser = function (?string $role, string $status = 'active'): GatewayUser {
    $id = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway User',
        'email' => uniqid('user-', true).'@example.test',
        'password' => 'unused-test-hash',
        'role' => $role,
        'status' => $status,
    ]);

    return GatewayUser::query()->findOrFail($id);
};

it('allows all recognized active roles to use operational routes', function (?string $role) use ($createGatewayUser): void {
    $this->actingAs($createGatewayUser($role), 'web')
        ->get('/_authorization/operational')
        ->assertOk();
})->with([
    'unassigned role' => [null],
    'admin role' => ['admin'],
    'super-admin role' => ['super-admin'],
]);

it('allows OAuth client management only to admin and super-admin', function (?string $role, int $status): void {
    $id = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway User',
        'email' => uniqid('user-', true).'@example.test',
        'password' => 'unused-test-hash',
        'role' => $role,
        'status' => 'active',
    ]);

    $this->actingAs(GatewayUser::query()->findOrFail($id), 'web')
        ->get('/_authorization/oauth-clients')
        ->assertStatus($status);
})->with([
    'unassigned role is forbidden' => [null, 403],
    'admin is allowed' => ['admin', 200],
    'super-admin is allowed' => ['super-admin', 200],
]);

it('restricts role management and webhook keys to super-admin', function (): void {
    config(['services.payment_gateway.root_user_ids' => '1']);

    $id = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Admin',
        'email' => 'admin@example.test',
        'password' => 'unused-test-hash',
        'role' => 'admin',
        'status' => 'active',
    ]);

    $this->actingAs(GatewayUser::query()->findOrFail($id), 'web')
        ->get('/_authorization/user-roles')->assertForbidden();
    $this->get('/_authorization/webhook-keys')->assertForbidden();

    DB::connection('gateway_auth')->table('users')->where('id', $id)->update(['role' => 'super-admin']);

    $this->get('/_authorization/user-roles')->assertOk();
    $this->get('/_authorization/webhook-keys')->assertOk();
});

it('forbids role management to a super-admin who is not a configured root developer', function (): void {
    config(['services.payment_gateway.root_user_ids' => '1']);

    DB::connection('gateway_auth')->table('users')->insert([
        'id' => 1,
        'name' => 'Another Developer',
        'email' => 'another-developer@example.test',
        'password' => 'unused-test-hash',
        'role' => 'super-admin',
        'status' => 'active',
    ]);
    $userId = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Super Admin',
        'email' => 'super-admin@example.test',
        'password' => 'unused-test-hash',
        'role' => 'super-admin',
        'status' => 'active',
    ]);
    $this->actingAs(GatewayUser::query()->findOrFail($userId), 'web');

    $this->get('/_authorization/user-roles')->assertForbidden();
    $this->get('/_authorization/webhook-keys')->assertForbidden();
});

it('forbids role management when the configured root developer ID list is empty or malformed', function (string $configuredRootUserIds): void {
    config(['services.payment_gateway.root_user_ids' => $configuredRootUserIds]);

    $userId = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Root Super Admin',
        'email' => 'root-super-admin@example.test',
        'password' => 'unused-test-hash',
        'role' => 'super-admin',
        'status' => 'active',
    ]);
    $this->actingAs(GatewayUser::query()->findOrFail($userId), 'web');

    $this->get('/_authorization/user-roles')->assertForbidden();
    $this->get('/_authorization/webhook-keys')->assertForbidden();
})->with([
    'empty list' => [''],
    'invalid entry' => ['1,not-an-id'],
    'non-canonical ID' => ['01'],
]);

it('forbids role management when the configured root developer is not a super-admin', function (): void {
    config(['services.payment_gateway.root_user_ids' => '1']);

    $userId = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Root Admin',
        'email' => 'root-admin@example.test',
        'password' => 'unused-test-hash',
        'role' => 'admin',
        'status' => 'active',
    ]);
    $this->actingAs(GatewayUser::query()->findOrFail($userId), 'web');

    $this->get('/_authorization/user-roles')->assertForbidden();
    $this->get('/_authorization/webhook-keys')->assertForbidden();
});

it('uses the latest database role on the next request', function (): void {
    $userId = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Admin',
        'email' => 'admin@example.test',
        'password' => 'unused-test-hash',
        'role' => 'admin',
        'status' => 'active',
    ]);
    $this->actingAs(GatewayUser::query()->findOrFail($userId), 'web');

    DB::connection('gateway_auth')->table('users')->where('id', $userId)->update(['role' => null]);

    $this->get('/_authorization/oauth-clients')->assertForbidden();
    $this->get('/_authorization/operational')->assertOk();
});

it('rejects and logs out users whose current database status is inactive or whose row is missing', function (string $case) use ($createGatewayUser): void {
    $user = $createGatewayUser('admin');
    $this->actingAs($user, 'web');

    if ($case === 'inactive') {
        DB::connection('gateway_auth')->table('users')->where('id', $user->getKey())->update(['status' => 'inactive']);
    } else {
        DB::connection('gateway_auth')->table('users')->where('id', $user->getKey())->delete();
    }

    $this->get('/_authorization/operational')
        ->assertRedirect(route('login'));
    $this->assertGuest('web');
})->with(['inactive', 'missing']);
