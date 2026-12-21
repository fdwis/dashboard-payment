<?php

use App\Models\User;
use App\Services\Admin\AdminGatewayService;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalGatewayService;
use App\Support\GatewayPayload;

/**
 * T-53 contract tests only run against an explicitly enabled Payment Gateway
 * sandbox. Never store sandbox credentials in the repository and never run
 * these tests against production.
 */
function requireGatewaySandbox(object $test): void
{
    if (! config('dashboard.sandbox.enabled', false)) {
        $test->markTestSkipped('Gateway sandbox contract tests are disabled (DASHBOARD_SANDBOX_E2E=true required).');
    }

    if ((string) config('app.env') === 'production') {
        throw new RuntimeException('Gateway sandbox contract tests refuse to run in production.');
    }

    $baseUrl = rtrim((string) config('gateway.base_url', ''), '/');
    $activeKid = (string) config('gateway.assertion.active_kid', '');
    $privateKeys = config('gateway.assertion.private_keys', []);

    if ($baseUrl === '' || $activeKid === '' || ! is_array($privateKeys) || ! isset($privateKeys[$activeKid])) {
        throw new RuntimeException('Gateway sandbox base URL and assertion signing key must be configured.');
    }
}

function sandboxActor(
    string $kind,
    mixed $userId,
    mixed $organizationId = null,
    string $organizationRole = User::ORGANIZATION_ROLE_OWNER,
): User {
    $id = (int) $userId;

    if ($id <= 0) {
        throw new RuntimeException('T-53 sandbox fixture user ID is missing: '.$kind);
    }

    $user = new User;
    $user->id = $id;
    $user->name = 'Sandbox '.$kind;
    $user->email = strtolower($kind).'-'.$id.'@sandbox.test';
    $user->status = User::STATUS_ACTIVE;
    $user->email_verified_at = now();

    if ($kind === 'internal') {
        $user->account_type = User::ACCOUNT_TYPE_INTERNAL;
        $user->role = User::ROLE_SUPER_ADMIN;
        $user->organization_id = null;
        $user->organization_role = null;

        return $user;
    }

    $orgId = (int) $organizationId;

    if ($orgId <= 0) {
        throw new RuntimeException('T-53 sandbox fixture organization ID is missing for '.$kind);
    }

    $user->account_type = User::ACCOUNT_TYPE_EXTERNAL;
    $user->role = null;
    $user->organization_id = $orgId;
    $user->organization_role = $organizationRole;

    return $user;
}

function sandboxFixture(string $configKey): mixed
{
    $value = config('dashboard.sandbox.'.$configKey);

    if ($value === null || $value === '') {
        throw new RuntimeException('T-53 sandbox fixture is missing: dashboard.sandbox.'.$configKey);
    }

    return $value;
}

function expectSandboxException(callable $callback, array $allowedStatuses, ?string $expectedErrorKey = null): GatewayException
{
    try {
        $callback();
    } catch (GatewayException $exception) {
        expect($allowedStatuses)->toContain($exception->statusCode);

        if ($expectedErrorKey !== null) {
            expect($exception->errorKey)->toBe($expectedErrorKey);
        }

        expect($exception->getMessage())->not->toContain('PRIVATE KEY');
        expect($exception->getMessage())->not->toContain('X-Dashboard-Assertion');

        return $exception;
    }

    throw new RuntimeException('Expected GatewayException was not thrown.');
}

beforeEach(function () {
    requireGatewaySandbox($this);
});

test('sandbox internal admin provisions organization and reads it back', function () {
    $internal = sandboxActor('internal', sandboxFixture('internal_user_id'));
    $service = app(AdminGatewayService::class);
    $suffix = now()->format('His').random_int(100, 999);

    $created = $service->post($internal, '/organizations', [
        'name' => 'E2E Sandbox '.$suffix,
        'code_referal' => (string) random_int(100000, 999999),
    ]);

    expect($created->successful())->toBeTrue();

    $record = app(GatewayPayload::class)->record($created->data ?? []);
    $organizationId = app(GatewayPayload::class)->pick($record, ['id', 'organization_id']);

    expect($organizationId)->not->toBeNull();

    $detail = $service->get($internal, '/organizations/'.rawurlencode((string) $organizationId));
    expect($detail->successful())->toBeTrue();

    expect(json_encode($detail->data))->not->toContain('PRIVATE KEY');
});

test('sandbox enforces locked code referal and url policy', function () {
    $internal = sandboxActor('internal', sandboxFixture('internal_user_id'));
    $admin = app(AdminGatewayService::class);

    $lockedId = sandboxFixture('locked_referral_client_id');

    expectSandboxException(
        fn () => $admin->patch($internal, '/referral-clients/'.rawurlencode((string) $lockedId), [
            'code_referal' => '999999',
        ]),
        [409],
        'conflict',
    );

    $configId = sandboxFixture('referral_config_id');
    $invalidUrl = (string) config('dashboard.sandbox.invalid_notify_url', 'http://127.0.0.1/notify');

    expectSandboxException(
        fn () => $admin->put($internal, '/referral-notify-configs/'.rawurlencode((string) $configId).'/notify-url', [
            'url_notify' => $invalidUrl,
        ]),
        [422],
        'validation_failed',
    );
});

test('sandbox marks ip whitelist enforcement as inactive', function () {
    $owner = sandboxActor(
        'owner',
        sandboxFixture('owner_user_id'),
        sandboxFixture('owner_organization_id'),
    );

    $response = app(PortalGatewayService::class)->get($owner, '/ip-whitelists');
    expect($response->successful())->toBeTrue();

    $payload = app(GatewayPayload::class);
    $data = $response->data ?? [];
    $enforcement = $payload->pick(
        $payload->meta($data),
        ['enforcement_active'],
        $payload->pick($data, ['enforcement_active'], null),
    );

    expect($enforcement)->toBeFalse();
});

test('sandbox blocks inactive organization portal access', function () {
    $owner = sandboxActor(
        'inactive_owner',
        sandboxFixture('inactive_owner_user_id'),
        sandboxFixture('inactive_organization_id'),
    );

    $exception = expectSandboxException(
        fn () => app(PortalGatewayService::class)->get($owner, '/organization'),
        [403, 423],
    );

    expect($exception->isOrganizationInactive())->toBeTrue();
});

test('sandbox enforces tenant isolation and member read access', function () {
    $otherOwner = sandboxActor(
        'other_owner',
        sandboxFixture('other_tenant_owner_user_id'),
        sandboxFixture('other_tenant_organization_id'),
    );
    $auditLogId = sandboxFixture('other_tenant_audit_log_id');

    expectSandboxException(
        fn () => app(PortalGatewayService::class)->get($otherOwner, '/audit-logs/'.rawurlencode((string) $auditLogId)),
        [404],
        'not_found',
    );

    $member = sandboxActor(
        'member',
        sandboxFixture('member_user_id'),
        sandboxFixture('member_organization_id'),
        User::ORGANIZATION_ROLE_MEMBER,
    );

    $response = app(PortalGatewayService::class)->get($member, '/organization');
    expect($response->successful())->toBeTrue();
});

test('sandbox accepts signed dashboard requests for read-only data endpoints', function () {
    $owner = sandboxActor(
        'owner',
        sandboxFixture('owner_user_id'),
        sandboxFixture('owner_organization_id'),
    );
    $service = app(PortalGatewayService::class);

    foreach (['/organization', '/tagihans', '/audit-logs'] as $endpoint) {
        $response = $service->get($owner, $endpoint);
        expect($response->successful())->toBeTrue($endpoint.' should succeed against sandbox');
    }

    expect((string) config('gateway.assertion.active_kid'))->not->toBeEmpty();
});
