<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

test('admin list tables use row numbers instead of internal ids', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();
        $meta = ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1];

        if (str_contains($url, '/api/admin/payment-types')) {
            return Http::response(['data' => [['id' => 3, 'name' => 'Virtual Account']]], 200);
        }

        if (str_contains($url, '/api/admin/referral-clients')) {
            return Http::response([
                'data' => [[
                    'id' => 1,
                    'client_id' => 'client-1',
                    'client_name' => 'Client One',
                    'code_referal' => '123456',
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/admin/referral-notify-configs')) {
            return Http::response([
                'data' => [[
                    'id' => 8,
                    'referal_client_id' => 1,
                    'jenis_pembayaran_id' => 3,
                    'display_name' => 'Config A',
                    'is_active' => true,
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/admin/ip-whitelists')) {
            return Http::response([
                'data' => [['id' => 4, 'cidr' => '10.0.0.0/24', 'label' => 'Office', 'status' => 'active']],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/admin/notify-logs')) {
            return Http::response([
                'data' => [[
                    'id' => 1,
                    'transaction_id' => 'REF-1',
                    'event_id' => 'evt-1',
                    'status' => 'failed',
                    'attempts' => 1,
                    'last_attempt_at' => '2026-12-18 10:00:00',
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/admin/audit-logs')) {
            return Http::response([
                'data' => [[
                    'id' => 7,
                    'event' => 'organization.updated',
                    'actor_user_id' => 3,
                    'organization_id' => 4,
                    'request_id' => 'req-7',
                    'created_at' => '2026-12-18 12:00:00',
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/admin/organizations')) {
            return Http::response([
                'data' => [['id' => 1, 'name' => 'Org A', 'code_referal' => '123456', 'status' => 'active']],
                'meta' => $meta,
            ], 200);
        }

        return Http::response([
            'data' => [['id' => 99, 'bill_code' => 'BILL-1', 'customer_name' => 'Budi', 'status' => 'paid']],
            'meta' => $meta,
        ], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $urls = [
        '/admin/organizations',
        '/admin/referral-clients',
        '/admin/referral-notify-configs',
        '/admin/ip-whitelists',
        '/admin/notify-logs',
        '/admin/audit-logs',
        '/admin/tagihans',
        '/admin/pembayarans',
        '/admin/transactions',
        '/admin/logs',
    ];

    foreach ($urls as $url) {
        $response = $this->get($url)->assertOk();
        $response->assertSee('>No.</th>', false);
        $response->assertDontSee('>ID</th>', false);
        $response->assertSeeText('No.');
    }

    $root = $this->actingAsFullAdmin('root');
    config(['dashboard.root_user_ids' => [$root->id]]);
    $internal = $this->get('/admin/internal-users')->assertOk();
    $internal->assertSee('>No.</th>', false);
    $internal->assertDontSee('>ID</th>', false);
});

test('transaction data tables number rows sequentially across columns', function () {
    Http::fake(function (ClientRequest $request) {
        return Http::response([
            'data' => [
                ['id' => 99, 'bill_code' => 'BILL-1', 'customer_name' => 'Budi', 'status' => 'paid'],
                ['id' => 98, 'bill_code' => 'BILL-2', 'customer_name' => 'Sari', 'status' => 'paid'],
                ['id' => 97, 'bill_code' => 'BILL-3', 'customer_name' => 'Andi', 'status' => 'paid'],
            ],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 3],
        ], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $adminHtml = $this->get('/admin/tagihans')->assertOk()->getContent();
    expect($adminHtml)->toMatch('/>No\.<\/th>.*?<td[^>]*>\s*1\s*<\/td>.*?<td[^>]*>\s*2\s*<\/td>.*?<td[^>]*>\s*3\s*<\/td>/s');
    expect($adminHtml)->not->toMatch('/<td[^>]*>\s*1\s*<\/td>\s*<td[^>]*>\s*1\s*<\/td>/s');

    $this->actingAsPortalUser('owner', 10);
    $portalHtml = $this->get('/portal/tagihans')->assertOk()->getContent();
    expect($portalHtml)->toMatch('/>No\.<\/th>.*?<td[^>]*>\s*1\s*<\/td>.*?<td[^>]*>\s*2\s*<\/td>.*?<td[^>]*>\s*3\s*<\/td>/s');
});

test('row numbers continue across pages while links keep using ids', function () {
    Http::fake(function (ClientRequest $request) {
        if (str_contains($request->url(), '/api/admin/organizations')) {
            return Http::response([
                'data' => [
                    ['id' => 31, 'name' => 'Org 31', 'code_referal' => '123456', 'status' => 'active'],
                    ['id' => 32, 'name' => 'Org 32', 'code_referal' => '654321', 'status' => 'active'],
                ],
                'meta' => ['current_page' => 2, 'last_page' => 3, 'per_page' => 15, 'total' => 32],
            ], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $response = $this->get('/admin/organizations?page=2')->assertOk();
    $html = $response->getContent();

    expect($html)->toMatch('/>No\.<\/th>.*?<td>\s*16\s*<\/td>/s');
    expect($html)->toMatch('/<td>\s*17\s*<\/td>/s');
    $response->assertSee('/admin/organizations/31', false);
    $response->assertSee('/admin/organizations/32', false);
});

test('admin detail pages use meaningful context instead of raw ids', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_contains($url, '/api/admin/organizations/5/users')) {
            return Http::response([
                'data' => [[
                    'id' => 2,
                    'name' => 'User Satu',
                    'email' => 'user@example.test',
                    'organization_role' => 'member',
                    'status' => 'active',
                    'email_verified_at' => null,
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        if (str_ends_with($url, '/api/admin/organizations/5')) {
            return Http::response(['data' => [
                'id' => 5,
                'name' => 'Organisasi Lima',
                'code_referal' => '111111',
                'status' => 'active',
                'referal_client_id' => 9,
                'oauth_client_id' => 'client-uuid-5',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/referral-clients/2/webhook-keys')) {
            return Http::response([
                'data' => [['key_id' => 'key-1', 'status' => 'pending', 'created_at' => '2026-12-18']],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        if (str_ends_with($url, '/api/admin/referral-clients/9')) {
            return Http::response(['data' => [
                'id' => 9,
                'client_id' => 'client-uuid-9',
                'client_name' => 'Client Nine',
                'code_referal' => '654321',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/referral-clients/2')) {
            return Http::response(['data' => [
                'id' => 2,
                'client_id' => 'client-2',
                'client_name' => 'Sipradipa',
                'code_referal' => '222222',
                'url_notify' => 'https://hook.example.test/parent',
                'url_approval_status' => 'approved',
                'notify_configs_count' => 1,
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/referral-notify-configs/8')) {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 2,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => 'Config A',
                'is_active' => true,
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/ip-whitelists/4')) {
            return Http::response(['data' => [
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/oauth-clients/client-uuid-1')) {
            return Http::response(['data' => [
                'id' => 'client-uuid-1',
                'client_id' => 'client-uuid-1',
                'name' => 'Client Satu',
                'grant_types' => ['client_credentials'],
                'revoked' => false,
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/organizations/5')
        ->assertOk()
        ->assertSeeText('Organisasi Lima')
        ->assertSeeText('Client Nine')
        ->assertSee('Kode: 654321')
        ->assertDontSee('ID: 5');

    $this->get('/admin/organizations/5/users')
        ->assertOk()
        ->assertSeeText('Organisasi: Organisasi Lima')
        ->assertDontSee('Organisasi #5')
        ->assertDontSee('>ID</th>', false);

    $this->get('/admin/referral-clients/2')
        ->assertOk()
        ->assertSeeText('Sipradipa')
        ->assertSee('Kode: 222222')
        ->assertDontSee('ID: 2');

    $this->get('/admin/referral-notify-configs/8')
        ->assertOk()
        ->assertSeeText('Config A')
        ->assertSeeText('Sipradipa')
        ->assertSee('Kode: 222222')
        ->assertDontSee('ID: 8');

    $this->get('/admin/ip-whitelists/4')
        ->assertOk()
        ->assertSeeText('10.0.0.0/24')
        ->assertDontSee('ID: 4');

    $this->get('/admin/oauth-clients/client-uuid-1')
        ->assertOk()
        ->assertSeeText('Client Satu')
        ->assertDontSee('ID: client-uuid-1');

    $this->get('/admin/referral-clients/2/webhook-keys')
        ->assertOk()
        ->assertSeeText('Sipradipa')
        ->assertSee('Kode: 222222')
        ->assertDontSee('Referral parent #2');
});

test('admin audit and notify log details show technical information separately', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_ends_with($url, '/api/admin/audit-logs/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 4,
                'subject_type' => 'Organization',
                'subject_id' => 5,
                'request_id' => 'req-7',
                'created_at' => '2026-12-18 12:00:00',
            ]], 200);
        }

        if (str_contains($url, '/api/admin/audit-logs')) {
            return Http::response([
                'data' => [
                    [
                        'id' => 7,
                        'event' => 'organization.updated',
                        'actor_name' => 'Admin Audit',
                        'organization_name' => 'Org Audit',
                        'request_id' => 'req-7',
                        'created_at' => '2026-12-18 12:00:00',
                    ],
                    [
                        'id' => 8,
                        'event' => 'organization.revoked',
                        'actor_user_id' => 3,
                        'organization_id' => 4,
                        'request_id' => 'req-8',
                        'created_at' => '2026-12-18 12:00:00',
                    ],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 2],
            ], 200);
        }

        if (str_ends_with($url, '/api/admin/notify-logs/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'transaction_id' => 'REF-1',
                'event_id' => 'evt-1',
                'status' => 'failed',
                'attempts' => 1,
                'endpoint' => 'https://hook.example.test',
                'last_attempt_at' => '2026-12-18 10:00:00',
            ]], 200);
        }

        if (str_contains($url, '/api/admin/notify-logs')) {
            return Http::response([
                'data' => [[
                    'id' => 1,
                    'transaction_id' => 'REF-1',
                    'event_id' => 'evt-1',
                    'status' => 'failed',
                    'attempts' => 1,
                    'last_attempt_at' => '2026-12-18 10:00:00',
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $auditIndex = $this->get('/admin/audit-logs')->assertOk();
    $auditIndex->assertSeeText('Admin Audit');
    $auditIndex->assertSeeText('Org Audit');
    $auditIndex->assertSeeText('User #3');
    $auditIndex->assertSeeText('Organisasi #4');

    $auditDetail = $this->get('/admin/audit-logs/7')->assertOk();
    $auditDetail->assertDontSee('ID: 7');
    $auditDetail->assertSeeText('Informasi Teknis');
    $auditDetail->assertSeeText('ID Log');
    $auditDetail->assertSeeText('Actor User ID');
    $auditDetail->assertSeeText('Subject ID');
    $auditDetail->assertSeeText('req-7');

    $notifyDetail = $this->get('/admin/notify-logs/1')->assertOk();
    $notifyDetail->assertDontSee('ID: 1');
    $notifyDetail->assertSeeText('Kode Tagihan: REF-1');
    $notifyDetail->assertSeeText('Event: evt-1');
    $notifyDetail->assertSeeText('Informasi Teknis');
    $notifyDetail->assertSeeText('ID Log');
});

test('portal list and detail pages use row numbers names and technical info', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();
        $meta = ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1];

        if (str_contains($url, '/api/portal/organization')) {
            return Http::response(['data' => [
                'id' => 10,
                'name' => 'Tenant Org',
                'status' => 'active',
                'oauth_client_id' => 'client-10',
                'referal_client_id' => 2,
                'code_referal' => '777777',
            ]], 200);
        }

        if (str_contains($url, '/api/portal/payment-types')) {
            return Http::response(['data' => [['id' => 3, 'name' => 'Virtual Account']]], 200);
        }

        if (str_ends_with($url, '/api/portal/referral-notify-configs/8')) {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 2,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => 'Config A',
                'is_active' => true,
            ]], 200);
        }

        if (str_contains($url, '/api/portal/referral-notify-configs')) {
            return Http::response([
                'data' => [[
                    'id' => 8,
                    'referal_client_id' => 2,
                    'jenis_pembayaran_id' => 3,
                    'display_name' => 'Config A',
                    'is_active' => true,
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/portal/referral-clients/2/webhook-keys')) {
            return Http::response([
                'data' => [['key_id' => 'key-1', 'status' => 'pending', 'created_at' => '2026-12-18']],
                'meta' => $meta,
            ], 200);
        }

        if (str_ends_with($url, '/api/portal/audit-logs/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 10,
                'request_id' => 'req-7',
                'created_at' => '2026-12-18 12:00:00',
            ]], 200);
        }

        if (str_ends_with($url, '/api/portal/notify-logs/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'transaction_id' => 'REF-1',
                'event_id' => 'evt-1',
                'status' => 'failed',
                'attempts' => 1,
                'last_attempt_at' => '2026-12-18 10:00:00',
            ]], 200);
        }

        if (str_contains($url, '/api/portal/ip-whitelists')) {
            return Http::response([
                'data' => [['id' => 4, 'cidr' => '10.0.0.0/24', 'label' => 'Office', 'status' => 'active']],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/portal/notify-logs')) {
            return Http::response([
                'data' => [[
                    'id' => 1,
                    'transaction_id' => 'REF-1',
                    'event_id' => 'evt-1',
                    'status' => 'failed',
                    'attempts' => 1,
                    'last_attempt_at' => '2026-12-18 10:00:00',
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/portal/audit-logs')) {
            return Http::response([
                'data' => [[
                    'id' => 7,
                    'event' => 'organization.updated',
                    'actor_name' => 'Admin Portal',
                    'organization_name' => 'Tenant Org',
                    'request_id' => 'req-7',
                    'created_at' => '2026-12-18 12:00:00',
                ]],
                'meta' => $meta,
            ], 200);
        }

        if (str_contains($url, '/api/portal/tagihans')) {
            return Http::response([
                'data' => [['id' => 99, 'bill_code' => 'BILL-1', 'status' => 'paid']],
                'meta' => $meta,
            ], 200);
        }

        return Http::response(['data' => [], 'meta' => $meta], 200);
    });
    $this->actingAsPortalUser('owner', 10);

    foreach ([
        '/portal/referral-notify-configs',
        '/portal/ip-whitelists',
        '/portal/notify-logs',
        '/portal/audit-logs',
        '/portal/tagihans',
    ] as $url) {
        $response = $this->get($url)->assertOk();
        $response->assertSee('>No.</th>', false);
        $response->assertDontSee('>ID</th>', false);
    }

    $this->get('/portal/referral-notify-configs')
        ->assertOk()
        ->assertSeeText('Tenant Org');

    $this->get('/portal/referral-notify-configs/8')
        ->assertOk()
        ->assertSeeText('Config A')
        ->assertSee('Kode: 777777')
        ->assertDontSee('ID: 8')
        ->assertDontSee('Referral parent #2');

    $this->get('/portal/referral-clients/2/webhook-keys')
        ->assertOk()
        ->assertSee('Kode: 777777')
        ->assertDontSee('Referral parent #2');

    $portalAudit = $this->get('/portal/audit-logs')->assertOk();
    $portalAudit->assertSeeText('Admin Portal');
    $portalAudit->assertSeeText('Tenant Org');

    $this->get('/portal/audit-logs/7')
        ->assertOk()
        ->assertSeeText('Informasi Teknis')
        ->assertSeeText('ID Log')
        ->assertDontSee('ID: 7');

    $this->get('/portal/notify-logs/1')
        ->assertOk()
        ->assertSeeText('Informasi Teknis')
        ->assertSeeText('ID Log')
        ->assertDontSee('ID: 1');
});
