<?php

use App\Services\Admin\OAuthClientService;
use App\Services\Admin\ReferralService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('referral read routes are available to staff but mutations require super admin', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET') {
            if (str_ends_with($request->url(), '/api/admin/payment-types')) {
                return Http::response(['data' => [['id' => 3, 'name' => 'Virtual Account']]], 200);
            }

            if (str_contains($request->url(), 'referral-notify-configs')) {
                return Http::response(['data' => [['id' => 2, 'referal_client_id' => 1, 'jenis_pembayaran_id' => 3, 'display_name' => 'Config A', 'is_active' => true]]], 200);
            }

            return Http::response(['data' => [['id' => 1, 'client_id' => 'client-1', 'code_referal' => '123456', 'url_approval_status' => 'approved']]], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/referral-clients')->assertOk()->assertSee('client-1');
    $this->get('/admin/referral-clients/1')->assertOk()->assertDontSee('Ubah Kode Referal');
    $this->get('/admin/referral-notify-configs')->assertOk()->assertSee('Config A');
    $this->get('/admin/referral-notify-configs/2')->assertOk()->assertDontSee('Ubah Config');

    $this->post('/admin/referral-clients', ['client_id' => 'client-1', 'code_referal' => '123456'])->assertForbidden();
    $this->patch('/admin/referral-clients/1', ['code_referal' => '654321'])->assertForbidden();
    $this->put('/admin/referral-clients/1/notify-url', ['url' => 'https://example.test/hook'])->assertForbidden();
    $this->delete('/admin/referral-clients/1/notify-url')->assertForbidden();
    $this->post('/admin/referral-notify-configs', [])->assertForbidden();
    $this->patch('/admin/referral-notify-configs/2', ['display_name' => 'Config B'])->assertForbidden();
    $this->delete('/admin/referral-notify-configs/2')->assertForbidden();
    $this->post('/admin/referral-notify-configs/2/restore')->assertForbidden();
    $this->put('/admin/referral-notify-configs/2/notify-url', ['url' => 'https://example.test/hook'])->assertForbidden();
    $this->delete('/admin/referral-notify-configs/2/notify-url')->assertForbidden();
});

test('referral parent list forwards per_page and renders table toolbar', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [[
                'id' => 1,
                'client_id' => 'client-1',
                'client_name' => 'Client One',
                'code_referal' => '111111',
                'url_approval_status' => 'approved',
                'notify_configs_count' => 1,
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 25, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $response = $this->get('/admin/referral-clients?per_page=25')->assertOk();
    $response->assertSee('Client One');
    $response->assertSee('data-per-page-form', false);
    $response->assertSee('<option value="25" selected>25 baris</option>', false);
    expect(strpos($response->getContent(), 'data-per-page-form'))->toBeLessThan(strpos($response->getContent(), '<table'));
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/referral-clients?per_page=25');
});

test('referral parent pages display oauth client names and link to filtered child configs', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;
        $url = $request->url();

        if (str_ends_with($url, '/api/admin/payment-types')) {
            return Http::response(['data' => [['id' => 3, 'name' => 'Virtual Account']]], 200);
        }

        if (preg_match('#/api/admin/referral-clients/(\d+)$#', $url, $matches) === 1) {
            return Http::response(['data' => [
                'id' => (int) $matches[1],
                'client_id' => 'client-2',
                'client_name' => 'Client Two',
                'code_referal' => '222222',
                'url_notify' => 'https://hook.example.test/parent',
                'url_approval_status' => 'approved',
                'notify_configs_count' => 3,
            ]], 200);
        }

        if (str_contains($url, '/api/admin/referral-clients')) {
            return Http::response([
                'data' => [
                    ['id' => 1, 'client_id' => 'client-1', 'client_name' => 'Client One', 'code_referal' => '111111', 'url_approval_status' => 'approved', 'notify_configs_count' => 1],
                    ['id' => 2, 'client_id' => 'client-2', 'client_name' => 'Client Two', 'code_referal' => '222222', 'url_approval_status' => 'not_configured', 'notify_configs_count' => 0],
                    ['id' => 3, 'client_id' => 'client-3', 'client_name' => null, 'code_referal' => '333333', 'url_approval_status' => 'not_configured', 'notify_configs_count' => 0],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 3],
            ], 200);
        }

        if (str_contains($url, '/api/admin/referral-notify-configs')) {
            return Http::response([
                'data' => [[
                    'id' => 8,
                    'referal_client_id' => 2,
                    'jenis_pembayaran_id' => 3,
                    'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                    'display_name' => 'Config Anak Dua',
                    'is_active' => true,
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $index = $this->get('/admin/referral-clients')->assertOk();
    $index->assertSeeText('Nama Client')
        ->assertSeeText('Client One')
        ->assertSeeText('Client Two')
        ->assertSeeText('client-3')
        ->assertDontSeeText('Client ID');

    $show = $this->get('/admin/referral-clients/2')->assertOk();
    $show->assertSeeTextInOrder([
        'Nama Client', 'Client Two',
        'Client ID', 'client-2',
        'Kode Referal', '222222',
        'Status URL', 'Disetujui',
        'URL Induk', 'https://hook.example.test/parent',
        'Config Anak', '3',
    ]);
    $show->assertSee(route('admin.referral-notify-configs.index', ['referal_client_id' => 2]), false);

    $configs = $this->get('/admin/referral-notify-configs?referal_client_id=2')->assertOk();
    $configs->assertSeeText('Config Anak Dua')
        ->assertSeeText('Client Two')
        ->assertSee('value="2" selected', false);

    $configRequest = collect($recorded)->first(
        fn (ClientRequest $request) => $request->method() === 'GET'
            && str_contains($request->url(), '/api/admin/referral-notify-configs'),
    );
    parse_str((string) parse_url($configRequest->url(), PHP_URL_QUERY), $configQuery);
    expect($configQuery['referal_client_id'] ?? null)->toBe('2');
});

test('super admin manages referral parent and parent notify url', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['id' => 3]], 201);
        }

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/admin/referral-clients/3')) {
            return Http::response(['data' => ['id' => 3, 'client_id' => 'client-3', 'code_referal' => '111111', 'url_notify' => null, 'url_approval_status' => 'not_configured']], 200);
        }

        if ($request->method() === 'GET' && str_contains($request->url(), '/api/admin/oauth-clients')) {
            return Http::response([
                'data' => [['id' => 'client-3', 'name' => 'Client Three']],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/referral-clients/create')
        ->assertOk()
        ->assertSee('Client Three')
        ->assertSee('client-3')
        ->assertDontSee('name="client_id" type="text"', false);
    $this->post('/admin/referral-clients', ['client_id' => 'client-3', 'code_referal' => '111111'])->assertRedirect('/admin/referral-clients/3');

    $this->get('/admin/referral-clients/3')->assertOk()->assertSee('client-3')->assertSee('Ubah Kode Referal');

    $this->patch('/admin/referral-clients/3', ['code_referal' => '222222'])->assertRedirect('/admin/referral-clients/3');
    $this->from('/admin/referral-clients/3')->put('/admin/referral-clients/3/notify-url', ['url' => 'https://example.test/hook'])->assertRedirect('/admin/referral-clients/3');
    $this->from('/admin/referral-clients/3')->delete('/admin/referral-clients/3/notify-url')->assertRedirect('/admin/referral-clients/3');

    $create = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'POST');
    expect(json_decode($create->body(), true))->toBe(['client_id' => 'client-3', 'code_referal' => '111111']);
    $patch = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'PATCH');
    expect(json_decode($patch->body(), true))->toBe(['code_referal' => '222222']);
    $urlPut = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'PUT');
    expect($urlPut->url())->toBe('http://gateway.test/api/admin/referral-clients/3/notify-url');
    expect(json_decode($urlPut->body(), true))->toBe(['url_notify' => 'https://example.test/hook']);
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->method() === 'DELETE' && $request->url() === 'http://gateway.test/api/admin/referral-clients/3/notify-url'))->toBeTrue();
});

test('referral parent maps 409 lock and 422 url policy errors', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'PATCH') {
            return Http::response(['message' => 'Kode referal terkunci.'], 409);
        }

        return Http::response([
            'message' => 'URL tidak valid.',
            'errors' => ['url_notify' => ['URL tidak diizinkan oleh kebijakan.']],
        ], 422);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/referral-clients/3')
        ->patch('/admin/referral-clients/3', ['code_referal' => '222222'])
        ->assertRedirect('/admin/referral-clients/3')
        ->assertSessionHas('error', 'Kode referal terkunci.');

    $this->from('/admin/referral-clients/3')
        ->put('/admin/referral-clients/3/notify-url', ['url' => 'https://example.test/hook'])
        ->assertRedirect('/admin/referral-clients/3')
        ->assertSessionHasErrors(['url' => 'URL tidak diizinkan oleh kebijakan.']);
});

test('referral parent notify url policy error is visible on the form', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'PUT') {
            return Http::response([
                'message' => 'URL tidak valid.',
                'errors' => ['url_notify' => ['URL tidak diizinkan oleh kebijakan.']],
            ], 422);
        }

        return Http::response(['data' => [
            'id' => 3,
            'client_id' => 'client-3',
            'code_referal' => '111111',
            'url_notify' => null,
            'url_approval_status' => 'not_configured',
        ]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/referral-clients/3')
        ->followingRedirects()
        ->put('/admin/referral-clients/3/notify-url', ['url' => 'https://example.test/hook'])
        ->assertOk()
        ->assertSee('Periksa kembali isian formulir.')
        ->assertSee('URL tidak diizinkan oleh kebijakan.');
});

test('super admin manages referral notify config archive restore and child url', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST' && str_ends_with($request->url(), '/api/admin/referral-notify-configs')) {
            return Http::response(['data' => ['id' => 8]], 201);
        }

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/admin/payment-types')) {
            return Http::response(['data' => [
                ['id' => 3, 'name' => 'Virtual Account'],
                ['id' => 4, 'name' => 'QRIS'],
            ]], 200);
        }

        if ($request->method() === 'GET' && preg_match('#/api/admin/referral-clients(\?.*)?$#', $request->url()) === 1) {
            return Http::response([
                'data' => [[
                    'id' => 1,
                    'client_id' => 'client-1',
                    'client_name' => 'Client One',
                    'code_referal' => '123456',
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1],
            ], 200);
        }

        if ($request->method() === 'GET' && preg_match('#/api/admin/referral-notify-configs(\?.*)?$#', $request->url()) === 1) {
            return Http::response([
                'data' => [[
                    'id' => 8,
                    'referal_client_id' => 1,
                    'jenis_pembayaran_id' => 3,
                    'display_name' => 'Config A',
                    'is_active' => true,
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1],
            ], 200);
        }

        if ($request->method() === 'GET') {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => 'Config A',
                'is_active' => true,
                'url_notify' => 'https://child.example.test/hook',
                'effective_url' => 'https://child.example.test/hook',
                'effective_url_source' => 'child',
                'url_approval_status' => 'approved',
            ]], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/referral-notify-configs/create')
        ->assertOk()
        ->assertSee('Client One')
        ->assertSee('Kode: 123456')
        ->assertDontSee('(#1)')
        ->assertDontSee('Client: client-1')
        ->assertSee('Virtual Account')
        ->assertSee('QRIS')
        ->assertDontSee('name="referal_client_id" type="number"', false)
        ->assertDontSee('name="jenis_pembayaran_id" type="number"', false);

    $this->get('/admin/referral-notify-configs?referal_client_id=1&jenis_pembayaran_id=3')
        ->assertOk()
        ->assertSee('value="1" selected', false)
        ->assertSee('value="3" selected', false);
    $this->post('/admin/referral-notify-configs', [
        'referal_client_id' => 1,
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config A',
    ])->assertRedirect('/admin/referral-notify-configs/8');

    $this->get('/admin/referral-notify-configs/8')
        ->assertOk()
        ->assertSee('https://child.example.test/hook')
        ->assertSee('Virtual Account')
        ->assertSee('Aktif')
        ->assertSee('URL Anak');

    $this->patch('/admin/referral-notify-configs/8', ['display_name' => 'Config B'])->assertRedirect('/admin/referral-notify-configs/8');
    $this->put('/admin/referral-notify-configs/8/notify-url', ['url' => 'https://new.example.test/hook'])->assertRedirect();
    $this->delete('/admin/referral-notify-configs/8/notify-url')->assertRedirect();
    $this->delete('/admin/referral-notify-configs/8')->assertRedirect('/admin/referral-notify-configs');
    $this->post('/admin/referral-notify-configs/8/restore')->assertRedirect('/admin/referral-notify-configs/8');

    $create = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/api/admin/referral-notify-configs'));
    expect(json_decode($create->body(), true))->toBe([
        'referal_client_id' => 1,
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config A',
    ]);
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->method() === 'DELETE' && $request->url() === 'http://gateway.test/api/admin/referral-notify-configs/8'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->method() === 'POST' && $request->url() === 'http://gateway.test/api/admin/referral-notify-configs/8/restore'))->toBeTrue();
    expect(collect($recorded)->contains(
        fn (ClientRequest $request) => $request->method() === 'PUT'
            && $request->url() === 'http://gateway.test/api/admin/referral-notify-configs/8/notify-url'
            && json_decode($request->body(), true) === ['url_notify' => 'https://new.example.test/hook'],
    ))->toBeTrue();
});

test('referral notify config validates input', function () {
    Http::fake();
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/referral-notify-configs/create')->post('/admin/referral-notify-configs', [
        'referal_client_id' => 'abc',
        'jenis_pembayaran_id' => '',
        'display_name' => '',
    ])->assertSessionHasErrors(['referal_client_id', 'jenis_pembayaran_id', 'display_name']);

    $this->from('/admin/referral-notify-configs/8')
        ->put('/admin/referral-notify-configs/8/notify-url', [
            'url' => 'https://example.test/'.str_repeat('a', 256),
        ])
        ->assertSessionHasErrors(['url' => 'URL webhook maksimal 255 karakter.']);

    Http::assertNothingSent();
});

test('admin referral lookups collect options across all pages', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $page = (int) ($query['page'] ?? 1);

        if (str_contains($url, '/api/admin/oauth-clients')) {
            return Http::response([
                'data' => [[
                    'id' => 'client-page-'.$page,
                    'name' => 'Client Page '.$page,
                ]],
                'meta' => ['current_page' => $page, 'last_page' => 2, 'per_page' => 1, 'total' => 2],
            ], 200);
        }

        if (str_contains($url, '/api/admin/referral-clients')) {
            return Http::response([
                'data' => [[
                    'id' => $page,
                    'client_id' => 'client-'.$page,
                    'client_name' => 'Client Page '.$page,
                    'code_referal' => '12345'.$page,
                ]],
                'meta' => ['current_page' => $page, 'last_page' => 2, 'per_page' => 1, 'total' => 2],
            ], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $actor = $this->actingAsFullAdmin('super-admin');

    $clients = app(OAuthClientService::class)->options($actor);
    $referrals = app(ReferralService::class)->options($actor);

    expect(array_column($clients, 'id'))->toBe(['client-page-1', 'client-page-2']);
    expect(array_column($referrals, 'id'))->toBe([1, 2]);
    expect(array_column($referrals, 'client_name'))->toBe(['Client Page 1', 'Client Page 2']);
});
