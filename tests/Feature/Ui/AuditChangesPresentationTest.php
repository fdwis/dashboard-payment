<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

test('admin audit detail renders comparison table for snapshot per-field and empty changes', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_ends_with($url, '/api/admin/audit-logs/322')) {
            return Http::response(['data' => [
                'id' => 322,
                'event' => 'webhook_key.activated',
                'subject_type' => 'referal_webhook_key',
                'subject_id' => 'key-uuid',
                'actor_user_id' => 1,
                'organization_id' => 97,
                'changes' => [
                    'before' => [
                        'status' => 'pending',
                        'name' => 'Kunci Lama',
                        'client_secret' => 'secret-before',
                    ],
                    'after' => [
                        'status' => 'active',
                        'name' => 'Kunci Lama',
                        'client_secret' => 'secret-after',
                    ],
                ],
                'request_id' => 'req-322',
                'created_at' => '2026-12-21 11:37:53',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/audit-logs/312')) {
            return Http::response(['data' => [
                'id' => 312,
                'event' => 'oauth_client.created',
                'changes' => [
                    'name' => ['before' => null, 'after' => 'Aplikasi Development Test'],
                ],
                'created_at' => '2026-12-21 10:33:00',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/audit-logs/10')) {
            return Http::response(['data' => [
                'id' => 10,
                'event' => 'oauth_client.secret_regenerated',
                'changes' => null,
                'created_at' => '2026-12-21 09:00:00',
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $snapshot = $this->get('/admin/audit-logs/322')->assertOk();
    $snapshot->assertSeeTextInOrder([
        'Perubahan Field',
        'Atribut',
        'Sebelum',
        'Sesudah',
        'Status',
        'Menunggu',
        'Aktif',
    ]);
    $snapshot->assertDontSeeText('Kunci Lama');
    $snapshot->assertDontSee('secret-before');
    $snapshot->assertDontSee('secret-after');
    $snapshot->assertDontSee('&quot;before&quot;', false);
    $snapshot->assertSee('aria-label="Perbandingan perubahan field audit log"', false);
    $snapshot->assertSee('class="table table-hover align-middle mb-0 w-100"', false);
    $snapshot->assertSee('text-wrap', false);
    $snapshot->assertSee('text-break', false);
    $snapshot->assertDontSee('table-responsive', false);
    $snapshot->assertDontSee('<caption', false);

    $perField = $this->get('/admin/audit-logs/312')->assertOk();
    $perField->assertSeeTextInOrder([
        'Perubahan Field',
        'Atribut',
        'Sebelum',
        'Sesudah',
        'Nama',
        'Tidak ada data',
        'Aplikasi Development Test',
    ]);

    $empty = $this->get('/admin/audit-logs/10')->assertOk();
    $empty->assertSeeText('Perubahan Field');
    $empty->assertSeeText('Audit log ini tidak mencatat perubahan field.');
    $empty->assertDontSee('>Atribut</th>', false);
});

test('portal audit detail renders escaped comparison values', function () {
    Http::fake(function (ClientRequest $request) {
        if (str_ends_with($request->url(), '/api/portal/audit-logs/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 10,
                'changes' => [
                    'before' => [
                        'status' => 'pending',
                        'note' => '<b>lama</b>',
                        'options' => ['mode' => 'a'],
                    ],
                    'after' => [
                        'status' => 'active',
                        'note' => '<b>baru</b>',
                        'options' => ['mode' => 'b'],
                    ],
                ],
                'request_id' => 'req-7',
                'created_at' => '2026-12-21 11:37:53',
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/audit-logs/7')->assertOk();
    $response->assertSeeTextInOrder([
        'Perubahan Field',
        'Atribut',
        'Sebelum',
        'Sesudah',
        'Status',
        'Menunggu',
        'Aktif',
    ]);
    $response->assertSee('&lt;b&gt;baru&lt;/b&gt;', false);
    $response->assertDontSee('<b>baru</b>', false);
    $response->assertDontSee('&quot;before&quot;', false);
    $response->assertSee('&quot;mode&quot;: &quot;a&quot;', false);
    $response->assertSee('&quot;mode&quot;: &quot;b&quot;', false);
    $response->assertSee('aria-label="Perbandingan perubahan field audit log"', false);
    $response->assertDontSee('table-responsive', false);
    $response->assertDontSee('<caption', false);
});
