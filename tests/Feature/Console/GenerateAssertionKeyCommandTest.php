<?php

use Illuminate\Support\Facades\Artisan;

function assertionKeyOutputValue(string $output, string $key): string
{
    if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $output, $matches) !== 1) {
        throw new RuntimeException('Output key not found: '.$key);
    }

    $value = trim($matches[1]);

    if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
        $value = substr($value, 1, -1);
    }

    return $value;
}

test('generate assertion key command prints env-ready private and public key json', function () {
    $exitCode = Artisan::call('dashboard:generate-assertion-key', [
        '--kid' => 'test-kid',
        '--bits' => 2048,
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(0);
    expect($output)->toContain('DASHBOARD_ASSERTION_ACTIVE_KID=test-kid');

    $privateJson = assertionKeyOutputValue($output, 'DASHBOARD_ASSERTION_PRIVATE_KEYS');
    $publicJson = assertionKeyOutputValue($output, 'DASHBOARD_ASSERTION_PUBLIC_KEYS');

    $privateMap = json_decode($privateJson, true, 512, JSON_THROW_ON_ERROR);
    $publicMap = json_decode($publicJson, true, 512, JSON_THROW_ON_ERROR);

    expect(array_keys($privateMap))->toBe(['test-kid']);
    expect(array_keys($publicMap))->toBe(['test-kid']);
    expect($privateMap['test-kid'])->toMatch('/BEGIN (RSA )?PRIVATE KEY/');
    expect($publicMap['test-kid'])->toContain('BEGIN PUBLIC KEY');

    $privateResource = openssl_pkey_get_private($privateMap['test-kid']);
    expect($privateResource)->not->toBeFalse();

    $payload = 'assertion-check-payload';
    $signature = '';
    expect(openssl_sign($payload, $signature, $privateResource, OPENSSL_ALGO_SHA256))->toBeTrue();
    expect(openssl_verify($payload, $signature, $publicMap['test-kid'], OPENSSL_ALGO_SHA256))->toBe(1);
});

test('generate assertion key rejects invalid key size and key id', function () {
    $exitCode = Artisan::call('dashboard:generate-assertion-key', [
        '--kid' => 'test-kid',
        '--bits' => 1024,
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('Ukuran key tidak valid');
    expect($output)->not->toContain('BEGIN PRIVATE KEY');

    $exitCode = Artisan::call('dashboard:generate-assertion-key', [
        '--kid' => 'bad kid/slash',
        '--bits' => 2048,
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('Key ID tidak valid');
    expect($output)->not->toContain('BEGIN PRIVATE KEY');
});

test('generate assertion key can write key files and refuses overwrite without force', function () {
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dashboard-assertion-key-'.uniqid();
    $privatePath = $directory.DIRECTORY_SEPARATOR.'private.pem';
    $publicPath = $directory.DIRECTORY_SEPARATOR.'public.pem';

    try {
        $exitCode = Artisan::call('dashboard:generate-assertion-key', [
            '--kid' => 'file-kid',
            '--private-out' => $privatePath,
            '--public-out' => $publicPath,
        ]);
        $output = Artisan::output();

        expect($exitCode)->toBe(0);
        expect(file_exists($privatePath))->toBeTrue();
        expect(file_exists($publicPath))->toBeTrue();
        expect(file_get_contents($privatePath))->toMatch('/BEGIN (RSA )?PRIVATE KEY/');
        expect(file_get_contents($publicPath))->toContain('BEGIN PUBLIC KEY');
        expect($output)->toContain('PRIVATE_KEY_FILE='.$privatePath);
        expect($output)->toContain('PUBLIC_KEY_FILE='.$publicPath);

        $originalPrivate = file_get_contents($privatePath);

        $exitCode = Artisan::call('dashboard:generate-assertion-key', [
            '--kid' => 'file-kid',
            '--private-out' => $privatePath,
            '--public-out' => $publicPath,
        ]);
        $output = Artisan::output();

        expect($exitCode)->toBe(1);
        expect($output)->toContain('Gunakan --force untuk menimpa');
        expect(file_get_contents($privatePath))->toBe($originalPrivate);

        $exitCode = Artisan::call('dashboard:generate-assertion-key', [
            '--kid' => 'file-kid',
            '--private-out' => $privatePath,
            '--public-out' => $publicPath,
            '--force' => true,
        ]);

        expect($exitCode)->toBe(0);
        expect(file_get_contents($privatePath))->not->toBe($originalPrivate);
    } finally {
        @unlink($privatePath);
        @unlink($publicPath);
        @rmdir($directory);
    }
});

test('generate assertion key produces a default kid and rejects identical file paths', function () {
    $exitCode = Artisan::call('dashboard:generate-assertion-key', ['--bits' => 2048]);
    $output = Artisan::output();

    expect($exitCode)->toBe(0);
    expect($output)->toMatch('/DASHBOARD_ASSERTION_ACTIVE_KID=dashboard-\d{14}/');

    $samePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'same-'.uniqid().'.pem';
    $exitCode = Artisan::call('dashboard:generate-assertion-key', [
        '--kid' => 'test-kid',
        '--private-out' => $samePath,
        '--public-out' => $samePath,
    ]);
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('tidak boleh sama');
});
