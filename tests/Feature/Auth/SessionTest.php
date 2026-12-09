<?php

use App\Auth\GatewayUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
});

$createGatewayUser = function (string $status = 'active'): GatewayUser {
    $id = DB::connection('gateway_auth')->table('users')->insertGetId([
        'name' => 'Gateway Admin',
        'email' => 'admin@example.test',
        'password' => Hash::make('correct-horse-battery-staple'),
        'role' => 'admin',
        'status' => $status,
    ]);

    return GatewayUser::query()->findOrFail($id);
};

it('redirects guests from the dashboard to the Able Pro login form', function (): void {
    $this->get(route('home'))
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSeeText('Payment Gateway Dashboard');
});

it('authenticates an active gateway user, rotates the session id, and redirects to the intended dashboard', function () use ($createGatewayUser): void {
    $user = $createGatewayUser();
    $this->get(route('home'))->assertRedirect(route('login'));
    $sessionIdBeforeLogin = app('session.store')->getId();

    $this->post(route('login.store'), [
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
    ])
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user, 'web');
    expect(app('session.store')->getId())->not->toBe($sessionIdBeforeLogin);
});

it('uses the same generic error for invalid credentials and inactive accounts without flashing passwords', function (string $status, string $password) use ($createGatewayUser): void {
    if ($status !== 'missing') {
        $createGatewayUser($status);
    }

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => $password,
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Email atau password tidak valid.'])
        ->assertSessionHas('_old_input.email', 'admin@example.test')
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest('web');
})->with([
    'unknown account' => ['missing', 'wrong-password'],
    'wrong password' => ['active', 'wrong-password'],
    'inactive account' => ['inactive', 'correct-horse-battery-staple'],
]);

it('limits login attempts by normalized email and client ip', function () use ($createGatewayUser): void {
    $createGatewayUser();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'ADMIN@example.test',
            'password' => 'wrong-password',
        ]);
    }

    $this->post(route('login.store'), [
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
    ])->assertTooManyRequests();

    $this->assertGuest('web');
});

it('logs out and invalidates the authenticated session', function () use ($createGatewayUser): void {
    $user = $createGatewayUser();
    $this->actingAs($user, 'web');

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest('web');
    $this->get(route('home'))->assertRedirect(route('login'));
});
