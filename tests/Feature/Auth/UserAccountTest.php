<?php

use App\Auth\GatewayUserProvider;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('gateway user provider is registered for the web session guard', function () {
    expect(config('auth.providers.users.driver'))->toBe('gateway');
    expect(config('auth.guards.web.driver'))->toBe('session');
    expect(config('auth.guards.web.provider'))->toBe('users');
    expect(Auth::guard('web')->getProvider())->toBeInstanceOf(GatewayUserProvider::class);
});

test('gateway user provider retrieves and validates existing user credentials', function () {
    $user = User::factory()->internalAdmin()->create([
        'email' => 'staff@example.test',
        'password' => Hash::make('correct-password'),
    ]);

    $provider = Auth::guard('web')->getProvider();

    expect($provider->retrieveById($user->id)?->is($user))->toBeTrue();
    expect($provider->retrieveByCredentials(['email' => 'staff@example.test'])?->is($user))->toBeTrue();
    expect($provider->retrieveByCredentials(['email' => 'staff@example.test', 'password' => 'ignored'])?->is($user))->toBeTrue();
    expect($provider->retrieveByCredentials(['email' => 'missing@example.test']))->toBeNull();
    expect($provider->validateCredentials($user, ['password' => 'correct-password']))->toBeTrue();
    expect($provider->validateCredentials($user, ['password' => 'wrong-password']))->toBeFalse();
});

test('gateway user provider can rehash passwords using the configured hasher', function () {
    $user = User::factory()->internalAdmin()->create();

    $oldHash = Hash::make('secret-password', ['rounds' => 10]);
    DB::table('users')->where('id', $user->id)->update(['password' => $oldHash]);
    $user->refresh();

    $provider = Auth::guard('web')->getProvider();
    $provider->rehashPasswordIfRequired($user, ['password' => 'secret-password']);

    $user->refresh();

    expect($user->password)->not->toBe($oldHash);
    expect(Hash::check('secret-password', $user->password))->toBeTrue();
    expect(Hash::check('secret-password', $oldHash))->toBeTrue();
});

test('user model protects gateway-owned role and org fields from mass assignment', function () {
    $user = new User([
        'name' => 'Test',
        'email' => 'test@example.test',
        'password' => 'secret-password',
        'role' => User::ROLE_SUPER_ADMIN,
        'status' => User::STATUS_INACTIVE,
        'account_type' => User::ACCOUNT_TYPE_EXTERNAL,
        'organization_id' => 99,
        'organization_role' => User::ORGANIZATION_ROLE_OWNER,
    ]);

    expect($user->role)->toBeNull();
    expect($user->status)->toBeNull();
    expect($user->account_type)->toBeNull();
    expect($user->organization_id)->toBeNull();
    expect($user->organization_role)->toBeNull();
    expect($user->toArray())->not->toHaveKey('password');
    expect($user->toArray())->not->toHaveKey('remember_token');
});

test('user account helpers classify internal and external roles fail closed', function () {
    expect(User::factory()->internalAdmin()->create()->isPrivileged())->toBeFalse();

    $superAdmin = User::factory()->internalSuperAdmin()->create();
    expect($superAdmin->isInternal())->toBeTrue();
    expect($superAdmin->hasValidInternalRole())->toBeTrue();
    expect($superAdmin->isPrivileged())->toBeTrue();
    expect($superAdmin->hasValidAccountConfiguration())->toBeTrue();

    $owner = User::factory()->externalOwner(12)->create();
    expect($owner->isExternal())->toBeTrue();
    expect($owner->hasValidOrganizationContext())->toBeTrue();
    expect($owner->isPrivileged())->toBeTrue();
    expect($owner->hasValidAccountConfiguration())->toBeTrue();

    $externalAdmin = User::factory()->externalAdmin(12)->create();
    expect($externalAdmin->isPrivileged())->toBeTrue();

    $member = User::factory()->externalMember(12)->create();
    expect($member->hasValidOrganizationContext())->toBeTrue();
    expect($member->isPrivileged())->toBeFalse();

    $invalidExternal = User::factory()->externalOwner(12)->create(['organization_role' => 'unknown']);
    expect($invalidExternal->hasValidOrganizationContext())->toBeFalse();
    expect($invalidExternal->isPrivileged())->toBeFalse();
    expect($invalidExternal->hasValidAccountConfiguration())->toBeFalse();

    $inactive = User::factory()->internalSuperAdmin()->inactive()->create();
    expect($inactive->isActive())->toBeFalse();
    expect($inactive->hasValidAccountConfiguration())->toBeFalse();

    $unverified = User::factory()->internalSuperAdmin()->unverified()->create();
    expect($unverified->hasValidAccountConfiguration())->toBeFalse();

    $unknownType = User::factory()->create(['account_type' => 'other']);
    expect($unknownType->isInternal())->toBeFalse();
    expect($unknownType->isExternal())->toBeFalse();
    expect($unknownType->isPrivileged())->toBeFalse();
    expect($unknownType->hasValidAccountConfiguration())->toBeFalse();
});

test('dashboard session defaults are configured for the shared database', function () {
    $original = [
        'env' => getenv('SESSION_LIFETIME'),
        'env_array' => $_ENV['SESSION_LIFETIME'] ?? null,
        'server' => $_SERVER['SESSION_LIFETIME'] ?? null,
    ];

    try {
        putenv('SESSION_LIFETIME');
        unset($_ENV['SESSION_LIFETIME'], $_SERVER['SESSION_LIFETIME']);

        $sessionConfig = require config_path('session.php');

        expect($sessionConfig['cookie'])->toBe('payment_dashboard_session');
        expect($sessionConfig['lifetime'])->toBe(30);
        expect($sessionConfig['http_only'])->toBeTrue();
        expect($sessionConfig['same_site'])->toBe('lax');
    } finally {
        if ($original['env'] === false) {
            putenv('SESSION_LIFETIME');
        } else {
            putenv('SESSION_LIFETIME='.$original['env']);
        }

        if ($original['env_array'] === null) {
            unset($_ENV['SESSION_LIFETIME']);
        } else {
            $_ENV['SESSION_LIFETIME'] = $original['env_array'];
        }

        if ($original['server'] === null) {
            unset($_SERVER['SESSION_LIFETIME']);
        } else {
            $_SERVER['SESSION_LIFETIME'] = $original['server'];
        }
    }
});
