<?php

use App\Auth\GatewayUser;
use App\Auth\GatewayUserProvider;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

$createProvider = function (): GatewayUserProvider {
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

    DB::connection('gateway_auth')->table('users')->insert([
        'id' => 41,
        'name' => 'Gateway Admin',
        'email' => 'admin@example.test',
        'password' => Hash::make('correct-horse-battery-staple'),
        'role' => 'admin',
        'status' => 'active',
    ]);

    return new GatewayUserProvider(app('hash'), GatewayUser::class);
};

it('retrieves a gateway user with only authentication columns', function () use ($createProvider): void {
    $provider = $createProvider();
    $executedQueries = [];

    DB::connection('gateway_auth')->listen(function (QueryExecuted $query) use (&$executedQueries): void {
        $executedQueries[] = strtolower(str_replace(['`', '"'], '', $query->sql));
    });

    $user = $provider->retrieveByCredentials([
        'email' => 'admin@example.test',
        'password' => 'correct-horse-battery-staple',
        'role' => 'super-admin',
    ]);

    expect($user)->toBeInstanceOf(GatewayUser::class)
        ->and($user->id)->toBe(41)
        ->and($user->role)->toBe('admin')
        ->and($user->status)->toBe('active')
        ->and($user->getAuthPassword())->not->toBeEmpty()
        ->and($user->toArray())->not->toHaveKeys(['password', 'remember_token'])
        ->and($executedQueries)->toHaveCount(1)
        ->and($executedQueries[0])->toBe('select id, name, email, password, role, status from users where email = ? limit 1');
});

it('validates a gateway user password without remember-token lookup', function () use ($createProvider): void {
    $provider = $createProvider();
    $user = $provider->retrieveByCredentials(['email' => 'admin@example.test']);

    expect($provider->validateCredentials($user, ['password' => 'correct-horse-battery-staple']))->toBeTrue()
        ->and($provider->validateCredentials($user, ['password' => 'incorrect']))->toBeFalse()
        ->and($provider->retrieveByToken($user->getAuthIdentifier(), 'remember-me-token'))->toBeNull();
});

it('does not write remember tokens or rehash passwords', function () use ($createProvider): void {
    $provider = $createProvider();
    $user = $provider->retrieveByCredentials(['email' => 'admin@example.test']);
    $originalPasswordHash = DB::connection('gateway_auth')->table('users')->value('password');
    $executedQueries = [];

    DB::connection('gateway_auth')->listen(function (QueryExecuted $query) use (&$executedQueries): void {
        $executedQueries[] = strtolower($query->sql);
    });

    expect(fn () => $provider->updateRememberToken($user, 'new-token'))
        ->toThrow(LogicException::class);

    $provider->rehashPasswordIfRequired(
        $user,
        ['password' => 'correct-horse-battery-staple'],
        force: true,
    );

    expect($executedQueries)->toBeEmpty();

    expect(DB::connection('gateway_auth')->table('users')->value('password'))
        ->toBe($originalPasswordHash);
});

it('registers the gateway provider as the configured auth provider', function (): void {
    $provider = Auth::createUserProvider('users');

    expect($provider)->toBeInstanceOf(GatewayUserProvider::class)
        ->and($provider->getModel())->toBe(GatewayUser::class)
        ->and((new GatewayUser)->getConnectionName())->toBe('gateway_auth');
});
