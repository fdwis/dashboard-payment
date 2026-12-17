<?php

use App\Services\Gateway\GatewayErrorMapper;

test('gateway error mapper maps status codes to safe error keys and messages', function () {
    $mapper = app(GatewayErrorMapper::class);

    $unauthorized = $mapper->map(401, ['message' => 'secret internal'], 'req-1');
    expect($unauthorized->errorKey)->toBe('unauthenticated');
    expect($unauthorized->statusCode)->toBe(401);
    expect($unauthorized->requestId)->toBe('req-1');
    expect($unauthorized->isUnauthenticated())->toBeTrue();
    expect($unauthorized->getMessage())->not->toContain('secret internal');

    $forbidden = $mapper->map(403);
    expect($forbidden->errorKey)->toBe('forbidden');
    expect($forbidden->isForbidden())->toBeTrue();

    $notFound = $mapper->map(404);
    expect($notFound->errorKey)->toBe('not_found');
    expect($notFound->isNotFound())->toBeTrue();

    $conflict = $mapper->map(409, ['message' => '<b>Kode referal terkunci.</b>']);
    expect($conflict->errorKey)->toBe('conflict');
    expect($conflict->getMessage())->toBe('Kode referal terkunci.');
    expect($conflict->isConflict())->toBeTrue();

    $fallbackConflict = $mapper->map(409);
    expect($fallbackConflict->getMessage())->toContain('konflik data');

    $rateLimited = $mapper->map(429, [], null, ['Retry-After' => ['45']]);
    expect($rateLimited->errorKey)->toBe('rate_limited');
    expect($rateLimited->retryAfterSeconds)->toBe(45);
    expect($rateLimited->isRateLimited())->toBeTrue();

    $unavailable = $mapper->map(503, ['message' => 'SQLSTATE internal stack trace']);
    expect($unavailable->errorKey)->toBe('gateway_unavailable');
    expect($unavailable->statusCode)->toBe(503);
    expect($unavailable->isUnavailable())->toBeTrue();
    expect($unavailable->getMessage())->not->toContain('SQLSTATE');
});

test('gateway error mapper normalizes validation field errors and sanitizes values', function () {
    $mapper = app(GatewayErrorMapper::class);

    $exception = $mapper->map(422, [
        'message' => 'Validation failed',
        'errors' => [
            'code_referal' => ['Kode referal sudah digunakan.', 123, ''],
            'url' => 'URL tidak valid.',
            'invalid_field' => ['1' => ['nested'], null],
            'empty_field' => [],
        ],
    ], 'req-422');

    expect($exception->errorKey)->toBe('validation_failed');
    expect($exception->requestId)->toBe('req-422');
    expect($exception->fieldErrors)->toBe([
        'code_referal' => ['Kode referal sudah digunakan.'],
        'url' => ['URL tidak valid.'],
    ]);
    expect($exception->isValidationFailed())->toBeTrue();
});

test('gateway error mapper resolves request id from payload header or fallback', function () {
    $mapper = app(GatewayErrorMapper::class);

    expect($mapper->map(404, ['request_id' => 'payload-req'])->requestId)->toBe('payload-req');
    expect($mapper->map(404, [], null, ['X-Request-Id' => ['header-req']])->requestId)->toBe('header-req');
    expect($mapper->map(404, [], 'fallback-req')->requestId)->toBe('fallback-req');
});

test('gateway error mapper detects inactive organization codes without flagging normal forbidden', function () {
    $mapper = new GatewayErrorMapper;

    $inactive = $mapper->map(403, ['error_code' => 'organization_inactive'], 'req-inactive');
    expect($inactive->errorCode)->toBe('organization_inactive');
    expect($inactive->isOrganizationInactive())->toBeTrue();

    $disabled = $mapper->map(403, ['code' => 'organization_disabled'], 'req-disabled');
    expect($disabled->isOrganizationInactive())->toBeTrue();

    $locked = $mapper->map(423, ['code' => 'organization_suspended'], 'req-locked');
    expect($locked->statusCode)->toBe(423);
    expect($locked->isOrganizationInactive())->toBeTrue();

    $messageOnly = $mapper->map(403, ['message' => 'Organization is inactive.'], 'req-message');
    expect($messageOnly->isOrganizationInactive())->toBeTrue();

    $normalForbidden = $mapper->map(403, ['error_code' => 'forbidden'], 'req-forbidden');
    expect($normalForbidden->isOrganizationInactive())->toBeFalse();
});

test('gateway error mapper handles transport invalid response and configuration errors safely', function () {
    $mapper = app(GatewayErrorMapper::class);

    $transport = $mapper->transportError('req-transport');
    expect($transport->errorKey)->toBe('gateway_unavailable');
    expect($transport->statusCode)->toBe(0);
    expect($transport->requestId)->toBe('req-transport');
    expect($transport->isUnavailable())->toBeTrue();

    $invalid = $mapper->invalidResponse('req-invalid');
    expect($invalid->errorKey)->toBe('invalid_response');
    expect($invalid->statusCode)->toBe(502);

    $config = $mapper->configurationError('req-config');
    expect($config->errorKey)->toBe('gateway_configuration');
    expect($config->statusCode)->toBe(0);
    expect($config->getMessage())->not->toContain('PRIVATE KEY');

    $unknown = $mapper->map(418, ['message' => 'teapot']);
    expect($unknown->errorKey)->toBe('gateway_error');
    expect($unknown->statusCode)->toBe(418);
});
