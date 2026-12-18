<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

function fullUiSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

test('account security forms require confirmation and flash status auto dismisses accessibly', function () {
    $user = User::factory()->internalAdmin()->create();

    $response = $this->actingAs($user)
        ->withSession(array_merge(fullUiSession(), ['status' => 'Perubahan tersimpan.']))
        ->get('/account/security')
        ->assertOk();

    $response->assertSee('data-confirm-title="Ubah password?"', false);
    $response->assertSee('data-confirm-title="Ubah email akun?"', false);
    $response->assertSee('data-alert-autodismiss="8000"', false);
    $response->assertSee('role="status"', false);
});

test('sensitive admin forms render confirmation metadata', function () {
    Http::fake(function (ClientRequest $request) {
        if (str_contains($request->url(), '/api/admin/organizations/5')) {
            return Http::response(['data' => [
                'id' => 5,
                'name' => 'Org A',
                'code_referal' => '123456',
                'status' => 'active',
            ]], 200);
        }

        if (str_contains($request->url(), '/api/admin/oauth-clients/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'client_id' => 'client-7',
                'name' => 'Client A',
                'status' => 'active',
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });

    $this->actingAsFullAdmin('super-admin');

    $organization = $this->get('/admin/organizations/5')->assertOk();
    $organization->assertSee('data-confirm-title="Simpan perubahan organisasi?"', false);
    $organization->assertSee('data-confirm-title="Revoke organisasi?"', false);
    $organization->assertSee('data-confirm-confirm-label="Revoke"', false);

    $oauth = $this->get('/admin/oauth-clients/7')->assertOk();
    $oauth->assertSee('data-confirm-title="Regenerasi secret?"', false);
    $oauth->assertSee('data-confirm-title="Revoke OAuth client?"', false);
});

test('sensitive portal forms render confirmation metadata and members do not see them', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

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

        if (str_contains($url, '/api/portal/referral-clients/5/webhook-keys')) {
            return Http::response(['data' => [[
                'key_id' => 'key-1',
                'status' => 'pending',
                'created_at' => '2026-12-18',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (str_contains($url, '/api/portal/notify-logs/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 1,
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $config = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $config->assertSee('data-confirm-title="Arsipkan config?"', false);
    $config->assertSee('data-confirm-title="Cabut URL anak?"', false);
    $config->assertSee('data-confirm-title="Cabut URL induk?"', false);

    $keys = $this->get('/portal/referral-clients/5/webhook-keys')->assertOk();
    $keys->assertSee('data-confirm-title="Terbitkan signing key?"', false);
    $keys->assertSee('data-confirm-title="Aktivasi/rotasi key?"', false);
    $keys->assertSee('data-confirm-title="Cabut signing key?"', false);

    $log = $this->get('/portal/notify-logs/1')->assertOk();
    $log->assertSee('data-confirm-title="Retry notify?"', false);

    $this->actingAsPortalUser('member', 10);

    $memberLog = $this->get('/portal/notify-logs/1')->assertOk();
    $memberLog->assertDontSee('data-confirm-title="Retry notify?"', false);
    $memberLog->assertDontSee(route('portal.notify-logs.retry', 1));
});

test('progressive enhancement modules keep fallback behavior and accessible feedback', function () {
    $confirm = file_get_contents(base_path('resources/js/modules/confirm.js'));
    expect($confirm)->toContain('event.preventDefault()');
    expect($confirm)->toContain('window.Swal.fire');
    expect($confirm)->toContain('buttonsStyling: false');
    expect($confirm)->toContain('window.confirm(text)');
    expect($confirm)->toContain('requestSubmit');
    expect($confirm)->not->toContain('console.log');

    $theme = file_get_contents(base_path('resources/js/modules/theme-settings.js'));
    expect($theme)->toContain('prefers-color-scheme: dark');
    expect($theme)->toContain('localStorage');
    expect($theme)->toContain('aria-pressed');
    expect($theme)->not->toContain('console.log');

    $otp = file_get_contents(base_path('resources/js/modules/mfa-code-input.js'));
    expect($otp)->toContain('data-otp-box');
    expect($otp)->toContain('clipboardData');
    expect($otp)->toContain('ArrowLeft');
    expect($otp)->not->toContain('console.log');

    $guard = file_get_contents(base_path('resources/js/modules/submit-guard.js'));
    expect($guard)->toContain('aria-busy');
    expect($guard)->toContain('Memproses...');
    expect($guard)->toContain('aria-disabled');
    expect($guard)->toContain('pageshow');
    expect($guard)->not->toContain('console.log');

    $alerts = file_get_contents(base_path('resources/js/modules/alerts.js'));
    expect($alerts)->toContain('data-alert-autodismiss');
    expect($alerts)->toContain('focusin');
    expect($alerts)->not->toContain('console.log');

    $copy = file_get_contents(base_path('resources/js/modules/copy-secret.js'));
    expect($copy)->toContain('data-copy-feedback');
    expect($copy)->toContain('Secret disalin ke clipboard.');
    expect($copy)->not->toContain('console.log');
});
