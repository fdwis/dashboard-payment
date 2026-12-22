<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('organization routes are restricted to internal super admin', function () {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/organizations')->assertForbidden();
    $this->post('/admin/organizations', ['name' => 'Org', 'code_referal' => '123456'])->assertForbidden();
    $this->patch('/admin/organizations/1', ['name' => 'Org', 'code_referal' => '123456'])->assertForbidden();
    $this->delete('/admin/organizations/1')->assertForbidden();

    Http::assertNothingSent();
});

test('organization list sends filters and renders paginated data', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [
                ['id' => 1, 'name' => 'Org A', 'code_referal' => '123456', 'status' => 'active'],
            ],
            'meta' => ['current_page' => 1, 'per_page' => 25, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $response = $this->get('/admin/organizations?per_page=25')->assertOk();
    $response->assertSee('Org A');
    $response->assertSee('123456');
    $response->assertSee('data-per-page-form', false);
    $response->assertSee('<option value="25" selected>25 baris</option>', false);
    expect(strpos($response->getContent(), 'data-per-page-form'))->toBeLessThan(strpos($response->getContent(), '<table'));
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/organizations?per_page=25');
    expect($recorded[0]->method())->toBe('GET');
});

test('organization create shows secret once and maps payload to gateway', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['id' => 5, 'client_secret' => 'secret-once-123']], 201);
        }

        return Http::response(['data' => ['id' => 5, 'name' => 'Baru', 'code_referal' => '654321', 'status' => 'active', 'code_referal_locked' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/organizations/create')->assertOk()->assertSee('Tambah Organisasi');

    $this->from('/admin/organizations/create')
        ->post('/admin/organizations', ['name' => 'Baru', 'code_referal' => '654321'])
        ->assertRedirect('/admin/organizations/5');

    $this->get('/admin/organizations/5')
        ->assertOk()
        ->assertSee('secret-once-123');

    $this->get('/admin/organizations/5')
        ->assertOk()
        ->assertDontSee('secret-once-123')
        ->assertSee('Terkunci', false);

    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/organizations');
    expect($recorded[0]->method())->toBe('POST');
    expect(json_decode($recorded[0]->body(), true))->toBe(['name' => 'Baru', 'code_referal' => '654321']);
});

test('organization create validates input and maps gateway validation and conflict errors', function () {
    $calls = [];
    Http::fake(function (ClientRequest $request) use (&$calls) {
        $calls[] = $request;

        if ($request->method() === 'POST') {
            return Http::response([
                'message' => 'Kode referal sudah digunakan.',
                'errors' => ['code_referal' => ['Kode referal sudah digunakan.']],
            ], 422);
        }

        return Http::response(['message' => 'Kode referal terkunci.'], 409);
    });

    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/organizations/create')->post('/admin/organizations', [
        'name' => '',
        'code_referal' => 'abc',
    ])->assertSessionHasErrors(['name', 'code_referal']);

    expect($calls)->toHaveCount(0);

    $this->from('/admin/organizations/create')->post('/admin/organizations', [
        'name' => 'Duplikat',
        'code_referal' => '123456',
    ])->assertRedirect('/admin/organizations/create')->assertSessionHasErrors('code_referal');

    $this->from('/admin/organizations/5')->patch('/admin/organizations/5', [
        'name' => 'Baru',
        'code_referal' => '123456',
    ])->assertRedirect('/admin/organizations/5')->assertSessionHas('error', 'Kode referal terkunci.');
});

test('organization update revoke and detail call expected gateway endpoints', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET') {
            return Http::response(['data' => ['id' => 5, 'name' => 'Baru', 'code_referal' => '654321', 'status' => 'active']], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/organizations/5')->assertOk()->assertSee('Detail Organisasi');

    $this->patch('/admin/organizations/5', ['name' => 'Ubah', 'code_referal' => '111111'])
        ->assertRedirect('/admin/organizations/5')
        ->assertSessionHas('status', 'Organisasi berhasil diperbarui.');

    $this->delete('/admin/organizations/5')
        ->assertRedirect('/admin/organizations')
        ->assertSessionHas('status', 'Organisasi dan OAuth client berhasil dinonaktifkan.');

    expect($recorded[1]->method())->toBe('PATCH');
    expect($recorded[1]->url())->toBe('http://gateway.test/api/admin/organizations/5');
    expect(json_decode($recorded[1]->body(), true))->toBe(['name' => 'Ubah', 'code_referal' => '111111']);
    expect($recorded[2]->method())->toBe('DELETE');
    expect($recorded[2]->url())->toBe('http://gateway.test/api/admin/organizations/5');
});
