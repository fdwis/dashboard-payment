<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\GatewayKeys;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

beforeEach(function (): void {
    GatewayKeys::configure();

    config([
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.banner.enabled' => true,
    ]);

    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function sandboxBannerOrganizationResponse(): array
{
    return [
        'data' => [
            'id' => 10,
            'name' => 'Org Sandbox Banner',
            'status' => 'active',
            'code_referal' => '123456',
        ],
    ];
}

/**
 * @return array<string, mixed>
 */
function sandboxBannerStatusResponse(mixed $lastResetAt = null, mixed $lastResetReason = null): array
{
    return [
        'data' => [
            'environment' => 'sandbox',
            'last_reset_at' => $lastResetAt,
            'last_reset_reason' => $lastResetReason,
        ],
    ];
}

function sandboxBannerHeader(ClientRequest $request, string $name): ?string
{
    foreach ($request->headers() as $headerName => $values) {
        if (strcasecmp($headerName, $name) !== 0) {
            continue;
        }

        if (is_array($values)) {
            return is_string($values[0] ?? null) ? $values[0] : null;
        }

        return is_string($values) ? $values : null;
    }

    return null;
}

test('sandbox portal shows SANDBOX banner and last reset info from gateway status endpoint', function (): void {
    $recorded = [];

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response(sandboxBannerOrganizationResponse(), 200);
        }

        if (str_ends_with($request->url(), '/api/portal/sandbox/status')) {
            return Http::response(sandboxBannerStatusResponse(
                '2026-12-30T09:00:00+07:00',
                'Reset pra-onboarding client baru',
            ), 200);
        }

        return Http::response(['message' => 'unexpected'], 500);
    });

    $user = $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/dashboard')->assertOk();

    $response->assertSee('data-sandbox-banner', false)
        ->assertSee('SANDBOX')
        ->assertSee('Portal Sandbox')
        ->assertSee('Reset pra-onboarding client baru')
        ->assertSee('datetime="2026-12-30T09:00:00+07:00"', false)
        ->assertSee('Ringkasan Portal');

    $statusRequests = array_values(array_filter(
        $recorded,
        static fn (ClientRequest $request): bool => str_ends_with($request->url(), '/api/portal/sandbox/status'),
    ));

    expect($statusRequests)->toHaveCount(1);

    $statusRequest = $statusRequests[0];

    expect($statusRequest->method())->toBe('GET')
        ->and($statusRequest->url())->toBe('http://gateway.test/api/portal/sandbox/status')
        ->and($statusRequest->body())->toBe('')
        ->and(sandboxBannerHeader($statusRequest, 'X-Sandbox-Service-Assertion'))->toBeNull();

    $assertion = sandboxBannerHeader($statusRequest, 'X-Dashboard-Assertion');

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);

    expect($decoded['payload']['sub'])->toBe((string) $user->id)
        ->and($decoded['payload']['htm'])->toBe('GET')
        ->and($decoded['payload']['htu'])->toBe('/api/portal/sandbox/status');

    $this->get('/portal/organization')
        ->assertOk()
        ->assertSee('SANDBOX')
        ->assertSee('Reset pra-onboarding client baru');
});

test('SANDBOX banner and reset status request are not shown in production', function (): void {
    $recorded = [];

    config([
        'app.env' => 'production',
        'sandbox_environment.environment.name' => 'production',
        'sandbox_environment.environment.is_sandbox' => false,
        'sandbox_environment.banner.enabled' => true,
    ]);

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(sandboxBannerOrganizationResponse(), 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/dashboard')->assertOk();

    $response->assertDontSee('data-sandbox-banner', false)
        ->assertDontSee('Portal Sandbox')
        ->assertDontSee('Belum ada riwayat reset sandbox.');

    expect(collect($recorded)->filter(
        static fn (ClientRequest $request): bool => str_contains($request->url(), '/sandbox/status'),
    ))->toHaveCount(0);
});

test('sandbox banner shows fallback text when no reset history exists', function (): void {
    $statusRequests = 0;

    Http::fake(function (ClientRequest $request) use (&$statusRequests) {
        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response(sandboxBannerOrganizationResponse(), 200);
        }

        if (str_ends_with($request->url(), '/api/portal/sandbox/status')) {
            $statusRequests++;

            return Http::response(sandboxBannerStatusResponse(null, null), 200);
        }

        return Http::response(['message' => 'unexpected'], 500);
    });

    $this->actingAsPortalUser('admin', 10);

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertSee('SANDBOX')
        ->assertSee('Belum ada riwayat reset sandbox.');

    expect($statusRequests)->toBe(1);
});

test('sandbox banner shows reason fallback when reset timestamp exists without reason', function (): void {
    Http::fake(function (ClientRequest $request) {
        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response(sandboxBannerOrganizationResponse(), 200);
        }

        return Http::response(sandboxBannerStatusResponse('2026-12-30T09:00:00+07:00', null), 200);
    });

    $this->actingAsPortalUser('member', 10);

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertSee('SANDBOX')
        ->assertSee('Belum ada alasan reset.');
});

test('sandbox banner keeps the page working safely when status endpoint fails', function (string $mode): void {
    Http::fake(function (ClientRequest $request) use ($mode) {
        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response(sandboxBannerOrganizationResponse(), 200);
        }

        if ($mode === 'exception') {
            throw new ConnectionException('status timeout with secret-detail');
        }

        if ($mode === 'malformed') {
            return Http::response('not-json with secret-detail', 200);
        }

        return Http::response(['message' => 'server failure with secret-detail'], 500);
    });

    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/dashboard')->assertOk();

    $response->assertSee('Ringkasan Portal')
        ->assertSee('SANDBOX')
        ->assertSee('Informasi reset terakhir belum dapat dimuat.')
        ->assertDontSee('secret-detail')
        ->assertDontSee('Belum ada riwayat reset sandbox.');
})->with(['exception', 'malformed', '500']);
