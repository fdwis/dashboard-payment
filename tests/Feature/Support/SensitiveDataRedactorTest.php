<?php

use App\Services\Support\SensitiveDataRedactor;

test('redactor replaces sensitive keys recursively and preserves safe metadata', function () {
    $redactor = new SensitiveDataRedactor;

    $redacted = $redactor->redact([
        'event' => 'auth.login.failed',
        'email' => 'staff@example.test',
        'password' => 'plain-password',
        'nested' => [
            'token_hash' => 'hash-value',
            'client_secret' => 'secret-value',
            'X-Dashboard-Assertion' => 'assertion-value',
            'safe' => 'visible',
        ],
        'attempts' => 3,
        'successful' => false,
        'note' => null,
    ]);

    expect($redacted['event'])->toBe('auth.login.failed');
    expect($redacted['email'])->toBe('staff@example.test');
    expect($redacted['password'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['nested']['token_hash'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['nested']['client_secret'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['nested']['X-Dashboard-Assertion'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['nested']['safe'])->toBe('visible');
    expect($redacted['attempts'])->toBe(3);
    expect($redacted['successful'])->toBeFalse();
    expect($redacted['note'])->toBeNull();
});

test('redactor handles different key casings and ignores partial matches', function () {
    $redactor = new SensitiveDataRedactor;

    $redacted = $redactor->redact([
        'Current_Password' => 'secret',
        'SIGNING-KEY' => 'secret',
        'failure_reason' => 'invalid_credentials',
        'status_code' => 200,
    ]);

    expect($redacted['Current_Password'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['SIGNING-KEY'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['failure_reason'])->toBe('invalid_credentials');
    expect($redacted['status_code'])->toBe(200);
});

test('redactor redacts private key blocks and bearer tokens in strings', function () {
    $redactor = new SensitiveDataRedactor;
    $pem = "-----BEGIN RSA PRIVATE KEY-----\nMIIEowIBAAKCAQEA\n-----END RSA PRIVATE KEY-----";

    $redacted = $redactor->redact([
        'key' => $pem,
        'header' => 'Bearer abcdef123456',
    ]);

    expect($redacted['key'])->toContain(SensitiveDataRedactor::REDACTED);
    expect($redacted['key'])->not->toContain('MIIEowIBAAKCAQEA');
    expect($redacted['header'])->toBe('Bearer '.SensitiveDataRedactor::REDACTED);
});

test('redactor removes jwt query credentials and throwable secrets', function () {
    $redactor = new SensitiveDataRedactor;
    $jwt = 'eyJhbGciOiJSUzI1NiJ9.eyJzdWIiOiIxMjM0NTY3ODkwIn0.c2lnbmF0dXJlMTIzNDU2Nzg5MA';

    $redacted = $redactor->redact([
        'message' => 'failed https://example.test/reset?token=reset-secret&email=user%40example.test',
        'assertion_text' => 'header '.$jwt,
        'signature' => 'signature-secret',
        'verification_url' => 'https://example.test/verify/secret-token',
        'exception' => new RuntimeException('failed with Bearer bearer-secret'),
        'safe' => 'visible',
    ]);

    expect($redacted['message'])->not->toContain('reset-secret');
    expect($redacted['message'])->toContain('token='.SensitiveDataRedactor::REDACTED);
    expect($redacted['assertion_text'])->not->toContain($jwt);
    expect($redacted['assertion_text'])->toContain(SensitiveDataRedactor::REDACTED);
    expect($redacted['signature'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['verification_url'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($redacted['exception']['message'])->not->toContain('bearer-secret');
    expect($redacted['safe'])->toBe('visible');

    expect($redactor->redactValue('token=value-secret'))->toContain(SensitiveDataRedactor::REDACTED);
    expect($redactor->redactValue('plain'))->toBe('plain');
});

test('allowOnly keeps allowlisted keys and redacts retained values', function () {
    $redactor = new SensitiveDataRedactor;

    $metadata = $redactor->allowOnly([
        'account_type' => 'internal',
        'ip' => '127.0.0.1',
        'password' => 'secret',
        'debug' => ['client_secret' => 'secret'],
    ], ['account_type', 'password', 'debug']);

    expect($metadata)->toHaveKey('account_type');
    expect($metadata)->not->toHaveKey('ip');
    expect($metadata)->toHaveKey('debug');
    expect($metadata['debug']['client_secret'])->toBe(SensitiveDataRedactor::REDACTED);
    expect($metadata['password'])->toBe(SensitiveDataRedactor::REDACTED);
});
