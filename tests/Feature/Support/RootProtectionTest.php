<?php

use App\Models\User;
use App\Support\RoleMatrix;
use App\Support\RootProtection;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('root protection fails closed when root ids are empty or invalid', function () {
    $protection = app(RootProtection::class);
    $admin = User::factory()->internalSuperAdmin()->create();

    config(['dashboard.root_user_ids' => []]);
    expect($protection->rootUserIds())->toBe([]);
    expect($protection->isRoot($admin))->toBeFalse();

    config(['dashboard.root_user_ids' => ['invalid', '0', '-5']]);
    expect($protection->rootUserIds())->toBe([]);
    expect($protection->isRoot($admin))->toBeFalse();
});

test('root protection recognizes only active registered internal super admin roots', function () {
    $protection = app(RootProtection::class);
    $root = User::factory()->internalSuperAdmin()->create();
    $otherSuperAdmin = User::factory()->internalSuperAdmin()->create();
    $staff = User::factory()->internalAdmin()->create();
    $owner = User::factory()->externalOwner(2)->create();

    config(['dashboard.root_user_ids' => [$root->id]]);

    expect($protection->isRoot($root))->toBeTrue();
    expect($protection->isRoot($otherSuperAdmin))->toBeFalse();
    expect($protection->isRoot($staff))->toBeFalse();
    expect($protection->isRoot($owner))->toBeFalse();
    expect($protection->isRoot(null))->toBeFalse();

    $root->forceFill(['status' => User::STATUS_INACTIVE])->save();

    expect($protection->isRoot($root->fresh()))->toBeFalse();
    expect($protection->isProtectedRootAccount($root->fresh()))->toBeTrue();
});

test('root target protection blocks actions against registered root accounts', function () {
    $protection = app(RootProtection::class);
    $root = User::factory()->internalSuperAdmin()->create();
    $staff = User::factory()->internalAdmin()->create();

    config(['dashboard.root_user_ids' => [$root->id]]);

    expect($protection->isProtectedRootAccount($root))->toBeTrue();
    expect($protection->isProtectedRootAccount($staff))->toBeFalse();

    expect(fn () => $protection->ensureTargetIsNotRoot($root))
        ->toThrow(AuthorizationException::class);

    $protection->ensureTargetIsNotRoot($staff);
});

test('role matrix delegates root detection and grants internal role capability only to root', function () {
    $matrix = app(RoleMatrix::class);
    $root = User::factory()->internalSuperAdmin()->create();
    $otherSuperAdmin = User::factory()->internalSuperAdmin()->create();

    config(['dashboard.root_user_ids' => [$root->id]]);

    expect($matrix->isRoot($root))->toBeTrue();
    expect($matrix->isRoot($otherSuperAdmin))->toBeFalse();
    expect($matrix->allows($root, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeTrue();
    expect($matrix->allows($otherSuperAdmin, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeFalse();

    config(['dashboard.root_user_ids' => []]);

    expect($matrix->allows($root, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeFalse();
});
