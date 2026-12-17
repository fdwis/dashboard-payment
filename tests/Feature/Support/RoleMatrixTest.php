<?php

use App\Models\User;
use App\Support\RoleMatrix;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('internal super admin has full internal capabilities and internal role capability only for root', function () {
    $matrix = app(RoleMatrix::class);
    $admin = User::factory()->internalSuperAdmin()->create();

    expect($matrix->allows($admin, RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_EXTERNAL_USERS_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_OAUTH_CLIENTS_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_REFERRAL_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_WEBHOOK_KEYS_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_IP_WHITELIST_MANAGE))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_NOTIFY_LOGS_RETRY))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_DATA_VIEW))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_AUDIT_LOGS_VIEW))->toBeTrue();
    expect($matrix->allows($admin, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeFalse();
    expect($matrix->allows($admin, RoleMatrix::PORTAL_DASHBOARD_VIEW))->toBeFalse();

    config(['dashboard.root_user_ids' => [$admin->id]]);

    expect($matrix->allows($admin, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeTrue();
    expect($matrix->isRoot($admin))->toBeTrue();
});

test('internal staff has cross tenant read and retry only', function () {
    $matrix = app(RoleMatrix::class);
    $staff = User::factory()->internalAdmin()->create();

    expect($matrix->allows($staff, RoleMatrix::ADMIN_DASHBOARD_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_REFERRAL_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_IP_WHITELIST_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_NOTIFY_LOGS_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_NOTIFY_LOGS_RETRY))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_DATA_VIEW))->toBeTrue();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_AUDIT_LOGS_VIEW))->toBeTrue();

    expect($matrix->allows($staff, RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_EXTERNAL_USERS_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_OAUTH_CLIENTS_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_REFERRAL_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_WEBHOOK_KEYS_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::ADMIN_IP_WHITELIST_MANAGE))->toBeFalse();
    expect($matrix->allows($staff, RoleMatrix::PORTAL_DASHBOARD_VIEW))->toBeFalse();
});

test('external owner, admin, and member follow the tenant capability matrix', function () {
    $matrix = app(RoleMatrix::class);

    $owner = User::factory()->externalOwner(7)->create();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_OAUTH_CLIENT_MANAGE))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_NOTIFY_URL_MANAGE))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_IP_WHITELIST_MANAGE))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_DATA_VIEW))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::PORTAL_AUDIT_LOGS_VIEW))->toBeTrue();
    expect($matrix->allows($owner, RoleMatrix::ADMIN_DASHBOARD_VIEW))->toBeFalse();
    expect($matrix->allows($owner, RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE))->toBeFalse();

    $tenantAdmin = User::factory()->externalAdmin(7)->create();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_OAUTH_CLIENT_MANAGE))->toBeFalse();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_NOTIFY_URL_MANAGE))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_IP_WHITELIST_MANAGE))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_DATA_VIEW))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_AUDIT_LOGS_VIEW))->toBeTrue();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_WEBHOOK_KEYS_VIEW))->toBeFalse();
    expect($matrix->allows($tenantAdmin, RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE))->toBeFalse();

    $member = User::factory()->externalMember(7)->create();
    expect($matrix->allows($member, RoleMatrix::PORTAL_DASHBOARD_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_ORGANIZATION_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_IP_WHITELIST_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_NOTIFY_LOGS_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_DATA_VIEW))->toBeTrue();
    expect($matrix->allows($member, RoleMatrix::PORTAL_AUDIT_LOGS_VIEW))->toBeTrue();

    expect($matrix->allows($member, RoleMatrix::PORTAL_OAUTH_CLIENT_MANAGE))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_NOTIFY_URL_MANAGE))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_WEBHOOK_KEYS_VIEW))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_IP_WHITELIST_MANAGE))->toBeFalse();
    expect($matrix->allows($member, RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY))->toBeFalse();
});

test('role matrix fails closed for invalid, inactive, or unverified accounts', function () {
    $matrix = app(RoleMatrix::class);

    expect($matrix->capabilitiesFor(null))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->internalSuperAdmin()->inactive()->create()))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->internalSuperAdmin()->unverified()->create()))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->create(['role' => 'unknown'])))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->create(['account_type' => 'other'])))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->externalOwner(7)->create(['organization_id' => null])))->toBe([]);
    expect($matrix->capabilitiesFor(User::factory()->externalOwner(7)->create(['organization_role' => 'unknown'])))->toBe([]);
});
