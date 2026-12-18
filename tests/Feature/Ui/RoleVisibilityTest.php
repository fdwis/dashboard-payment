<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

test('blade capability directive follows role matrix', function () {
    $this->actingAsFullAdmin('staff');
    expect(Blade::render("@canCapability(\App\Support\RoleMatrix::ADMIN_REFERRAL_VIEW)\nYES\n@endcanCapability"))->toContain('YES');
    expect(Blade::render("@canCapability(\App\Support\RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE)\nNO\n@endcanCapability"))->not->toContain('NO');

    $this->actingAsFullAdmin('super-admin');
    expect(Blade::render("@canCapability(\App\Support\RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE)\nYES\n@endcanCapability"))->toContain('YES');
});

test('internal staff sees read-only notices and no mutation controls', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (preg_match('#/api/admin/referral-clients/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 1,
                'client_id' => 'client-1',
                'code_referal' => '123456',
                'notify_url_status' => 'approved',
                'notify_configs_count' => 2,
                'notify_url' => 'https://parent.example.test/hook',
            ]], 200);
        }

        if (str_contains($url, '/api/admin/referral-clients')) {
            return Http::response(['data' => [[
                'id' => 1,
                'client_id' => 'client-1',
                'code_referal' => '123456',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (preg_match('#/api/admin/referral-notify-configs/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 2,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'display_name' => 'Config A',
                'status' => 'active',
            ]], 200);
        }

        if (str_contains($url, '/api/admin/referral-notify-configs')) {
            return Http::response(['data' => [[
                'id' => 2,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'display_name' => 'Config A',
                'status' => 'active',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (preg_match('#/api/admin/ip-whitelists/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
                'enforcement_active' => false,
            ]], 200);
        }

        if (str_contains($url, '/api/admin/ip-whitelists')) {
            return Http::response(['data' => [[
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1], 'enforcement_active' => false], 200);
        }

        if (preg_match('#/api/admin/notify-logs/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 1,
            ]], 200);
        }

        if (str_contains($url, '/api/admin/notify-logs')) {
            return Http::response(['data' => [[
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 1,
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        return Http::response(['data' => []], 200);
    });

    $this->actingAsFullAdmin('staff');

    $referralIndex = $this->get('/admin/referral-clients')->assertOk();
    $referralIndex->assertSee('Mode baca saja');
    $referralIndex->assertDontSee(route('admin.referral-clients.create'));
    $referralIndex->assertSee('aria-current="page"', false);

    $referralShow = $this->get('/admin/referral-clients/1')->assertOk();
    $referralShow->assertSee('Mode baca saja');
    $referralShow->assertDontSeeText('Ubah Kode Referal');
    $referralShow->assertDontSee(route('admin.referral-clients.update', 1));
    $referralShow->assertDontSee(route('admin.referral-clients.notify-url.update', 1));

    $configIndex = $this->get('/admin/referral-notify-configs')->assertOk();
    $configIndex->assertSee('Mode baca saja');
    $configIndex->assertDontSee(route('admin.referral-notify-configs.create'));

    $configShow = $this->get('/admin/referral-notify-configs/2')->assertOk();
    $configShow->assertSee('Mode baca saja');
    $configShow->assertDontSee(route('admin.referral-notify-configs.update', 2));
    $configShow->assertDontSee(route('admin.referral-notify-configs.destroy', 2));

    $ipIndex = $this->get('/admin/ip-whitelists')->assertOk();
    $ipIndex->assertSee('Mode baca saja');
    $ipIndex->assertDontSee(route('admin.ip-whitelists.create'));

    $ipShow = $this->get('/admin/ip-whitelists/4')->assertOk();
    $ipShow->assertSee('Mode baca saja');
    $ipShow->assertDontSee(route('admin.ip-whitelists.update', 4));
    $ipShow->assertDontSee(route('admin.ip-whitelists.destroy', 4));

    $logShow = $this->get('/admin/notify-logs/1')->assertOk();
    $logShow->assertSee(route('admin.notify-logs.retry', 1));
});

test('super admin and root see admin mutation controls and locked referral hides update', function () {
    Http::fake(function (ClientRequest $request) {
        if (str_contains($request->url(), '/api/admin/users')) {
            return Http::response(['data' => [[
                'id' => 9,
                'name' => 'Staff A',
                'email' => 'staff@example.test',
                'role' => 'admin',
                'status' => 'active',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (preg_match('#/api/admin/referral-clients/2$#', $request->url()) === 1) {
            return Http::response(['data' => [
                'id' => 2,
                'client_id' => 'client-2',
                'code_referal' => '654321',
                'code_referal_locked' => true,
                'notify_url_status' => 'approved',
                'notify_url' => 'https://parent.example.test/hook',
            ]], 200);
        }

        return Http::response(['data' => [
            'id' => 1,
            'client_id' => 'client-1',
            'code_referal' => '123456',
            'notify_url_status' => 'approved',
            'notify_url' => 'https://parent.example.test/hook',
        ]], 200);
    });

    $this->actingAsFullAdmin('super-admin');

    $active = $this->get('/admin/referral-clients/1')->assertOk();
    $active->assertDontSee('Mode baca saja');
    $active->assertSee(route('admin.referral-clients.update', 1));
    $active->assertSee('data-confirm-title="Ubah kode referal?"', false);

    $locked = $this->get('/admin/referral-clients/2')->assertOk();
    $locked->assertSee('Kode referal terkunci');
    $locked->assertDontSeeText('Ubah Kode Referal');
    $locked->assertDontSee('action="'.route('admin.referral-clients.update', 2).'"', false);

    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);

    $internal = $this->get('/admin/internal-users')->assertOk();
    $internal->assertSee(route('admin.internal-users.index'));
    $internal->assertSee(route('admin.users.role.update', 9));
    $internal->assertSee('data-confirm-title="Cabut role admin?"', false);
});

test('portal member sees read-only notices while owner and admin keep permitted controls', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_ends_with($url, '/api/portal/oauth-client')) {
            return Http::response(['data' => [
                'client_id' => 'client-1',
                'name' => 'Client A',
                'status' => 'active',
                'grant_type' => 'client_credentials',
            ]], 200);
        }

        if (preg_match('#/api/portal/referral-notify-configs/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'display_name' => 'Config A',
                'is_active' => true,
                'url_notify' => 'https://child.example.test/hook',
                'effective_url' => 'https://child.example.test/hook',
                'effective_url_source' => 'parent',
                'url_approval_status' => 'approved',
            ]], 200);
        }

        if (str_contains($url, '/api/portal/referral-notify-configs')) {
            return Http::response(['data' => [[
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'display_name' => 'Config A',
                'status' => 'active',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (preg_match('#/api/portal/ip-whitelists/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
                'enforcement_active' => false,
            ]], 200);
        }

        if (str_contains($url, '/api/portal/ip-whitelists')) {
            return Http::response(['data' => [[
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1], 'enforcement_active' => false], 200);
        }

        if (preg_match('#/api/portal/notify-logs/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 1,
            ]], 200);
        }

        if (str_contains($url, '/api/portal/notify-logs')) {
            return Http::response(['data' => [[
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 1,
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        return Http::response(['data' => []], 200);
    });

    $this->actingAsPortalUser('member', 10);

    $oauth = $this->get('/portal/oauth-client')->assertOk();
    $oauth->assertSee('Mode baca saja');
    $oauth->assertDontSeeText('Ubah Nama Client');
    $oauth->assertSee('aria-current="page"', false);

    $referralIndex = $this->get('/portal/referral-notify-configs')->assertOk();
    $referralIndex->assertSee('Mode baca saja');
    $referralIndex->assertDontSee(route('portal.referral-notify-configs.create'));

    $referralShow = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $referralShow->assertSee('Mode baca saja');
    $referralShow->assertDontSee(route('portal.referral-notify-configs.update', 8));
    $referralShow->assertDontSee(route('portal.referral-clients.webhook-keys.index', 1));

    $ipShow = $this->get('/portal/ip-whitelists/4')->assertOk();
    $ipShow->assertSee('Mode baca saja');
    $ipShow->assertDontSee(route('portal.ip-whitelists.update', 4));

    $logShow = $this->get('/portal/notify-logs/1')->assertOk();
    $logShow->assertSee('Mode baca saja');
    $logShow->assertDontSee(route('portal.notify-logs.retry', 1));

    $this->actingAsPortalUser('owner', 10);

    $ownerReferral = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $ownerReferral->assertDontSee('Mode baca saja');
    $ownerReferral->assertSee(route('portal.referral-notify-configs.update', 8));
    $ownerReferral->assertSee(route('portal.referral-clients.webhook-keys.index', 1));

    $this->actingAsPortalUser('admin', 10);

    $adminReferral = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $adminReferral->assertDontSee('Mode baca saja');
    $adminReferral->assertSee(route('portal.referral-notify-configs.update', 8));
});
