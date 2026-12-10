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
        'database.connections.gateway_account' => array_merge(config('database.connections.sqlite'), [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]),
    ]);
    DB::purge('gateway_auth');
    DB::purge('gateway_account');

    Schema::connection('gateway_auth')->create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->string('role')->nullable();
        $table->string('status');
    });

    Schema::connection('gateway_account')->create('audit_logs', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('actor_user_id');
        $table->string('subject_type', 40);
        $table->string('subject_id', 64);
        $table->string('event', 80);
        $table->longText('changes')->nullable();
        $table->text('reason')->nullable();
        $table->char('request_id', 36)->nullable();
        $table->timestamp('created_at')->useCurrent();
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
        ->assertSeeText('Payment Gateway Dashboard')
        ->assertSee('name="_token"', false);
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

    $audit = DB::connection('gateway_account')->table('audit_logs')->sole();

    expect((string) $audit->actor_user_id)->toBe((string) $user->getAuthIdentifier())
        ->and($audit->subject_type)->toBe('user')
        ->and($audit->subject_id)->toBe((string) $user->getAuthIdentifier())
        ->and($audit->event)->toBe('user.login.succeeded')
        ->and($audit->changes)->toBeNull()
        ->and($audit->reason)->toBeNull()
        ->and($audit->request_id)->toBeNull();
});

it('redirects to the intended URL only after a successful audited login', function () use ($createGatewayUser): void {
    $createGatewayUser();
    $intendedUrl = route('home').'?panel=overview';
    $this->withSession(['url.intended' => $intendedUrl]);

    $this->post(route('login.store'), [
        'email' => 'admin@example.test',
        'password' => 'wrong-password',
    ])->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
    ])->assertRedirect($intendedUrl);

    $this->assertAuthenticated('web');
    expect(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(1);
});

it('denies login and invalidates the session when the success audit cannot be written', function () use ($createGatewayUser): void {
    $createGatewayUser();
    Schema::connection('gateway_account')->drop('audit_logs');
    $this->withSession(['login_marker' => 'discard me', 'url.intended' => route('home').'?panel=overview']);
    $sessionIdBeforeLogin = app('session.store')->getId();
    $tokenBeforeLogin = app('session.store')->token();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery-staple',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Email atau password tidak valid.'])
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest('web');
    expect(app('session.store')->getId())->not->toBe($sessionIdBeforeLogin)
        ->and(app('session.store')->token())->not->toBe($tokenBeforeLogin);
    expect(app('session.store')->has('login_marker'))->toBeFalse();
    expect(app('session.store')->has('url.intended'))->toBeFalse();
    $this->get(route('home'))->assertRedirect(route('login'));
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
    expect(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(0);
})->with([
    'unknown account' => ['missing', 'wrong-password'],
    'wrong password' => ['active', 'wrong-password'],
    'inactive account' => ['inactive', 'correct-horse-battery-staple'],
]);

it('invalidates the session and rotates the CSRF token when an inactive account is rejected', function () use ($createGatewayUser): void {
    $createGatewayUser('inactive');
    $this->withSession(['login_marker' => 'discard me']);
    $sessionIdBeforeLogin = app('session.store')->getId();
    $tokenBeforeLogin = app('session.store')->token();

    $this->post(route('login.store'), [
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
    ])->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Email atau password tidak valid.']);

    $this->assertGuest('web');
    expect(app('session.store')->has('login_marker'))->toBeFalse();
    expect(app('session.store')->getId())->not->toBe($sessionIdBeforeLogin)
        ->and(app('session.store')->token())->not->toBe($tokenBeforeLogin)
        ->and(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(0);
});

it('validates missing and malformed login fields without authenticating or writing an audit', function (array $input, array $errors) use ($createGatewayUser): void {
    $createGatewayUser();

    $this->from(route('login'))
        ->post(route('login.store'), $input)
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors($errors)
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest('web');
    expect(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(0);
})->with([
    'missing fields' => [[], ['email', 'password']],
    'malformed email' => [['email' => 'not-an-email', 'password' => 'a password'], ['email']],
    'non-string email' => [['email' => ['admin@example.test'], 'password' => 'a password'], ['email']],
]);

it('renders the login form after rejecting an array email without exposing the password', function () use ($createGatewayUser): void {
    $createGatewayUser();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => ['admin@example.test'],
            'password' => 'sensitive-password-value',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('_old_input.password');

    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('id="email"', false)
        ->assertDontSee('sensitive-password-value');

    $this->assertGuest('web');
    expect(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(0);
});

it('requires a CSRF token for login when request forgery protection is enabled', function () use ($createGatewayUser): void {
    $createGatewayUser();
    app()->instance('env', 'local');
    $this->get(route('login'))->assertOk();
    $token = app('session.store')->token();
    $credentials = [
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
    ];

    $this->post(route('login.store'), $credentials)->assertStatus(419);
    $this->post(route('login.store'), $credentials + ['_token' => 'invalid'])->assertStatus(419);
    $this->assertGuest('web');
    expect(DB::connection('gateway_account')->table('audit_logs')->count())->toBe(0);

    $this->post(route('login.store'), $credentials + ['_token' => $token])
        ->assertRedirect(route('home'));
    $this->assertAuthenticated('web');
});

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
    $this->withSession(['login_marker' => 'discard me']);
    $sessionIdBeforeLogout = app('session.store')->getId();
    $tokenBeforeLogout = app('session.store')->token();

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest('web');
    expect(app('session.store')->has('login_marker'))->toBeFalse();
    expect(app('session.store')->getId())->not->toBe($sessionIdBeforeLogout)
        ->and(app('session.store')->token())->not->toBe($tokenBeforeLogout);
    $this->get(route('home'))->assertRedirect(route('login'));
});

it('requires a CSRF token for logout when request forgery protection is enabled', function () use ($createGatewayUser): void {
    $user = $createGatewayUser();
    app()->instance('env', 'local');
    $this->actingAs($user, 'web');
    $this->get(route('home'))->assertOk();
    $token = app('session.store')->token();

    $this->post(route('logout'))->assertStatus(419);
    $this->post(route('logout'), ['_token' => 'invalid'])->assertStatus(419);
    $this->assertAuthenticatedAs($user, 'web');

    $this->post(route('logout'), ['_token' => $token])->assertRedirect(route('login'));
    $this->assertGuest('web');
});
