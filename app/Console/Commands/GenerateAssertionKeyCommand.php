<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

#[Signature('dashboard:generate-assertion-key
    {--kid= : Key ID assertion (default: dashboard-YYYYMMDDHHMMSS)}
    {--bits=2048 : Ukuran RSA key (2048 atau 4096)}
    {--private-out= : Path file private key PEM}
    {--public-out= : Path file public key PEM}
    {--force : Timpa file output yang sudah ada}')]
#[Description('Generate RSA keypair untuk assertion Dashboard Payment')]
class GenerateAssertionKeyCommand extends Command
{
    public function handle(): int
    {
        $kid = trim((string) ($this->option('kid') ?: 'dashboard-'.now()->format('YmdHis')));
        $bits = (int) $this->option('bits');
        $privateOut = $this->optionalPath($this->option('private-out'));
        $publicOut = $this->optionalPath($this->option('public-out'));
        $force = (bool) $this->option('force');

        if (preg_match('/^[A-Za-z0-9._-]{1,64}$/', $kid) !== 1) {
            $this->error('Key ID tidak valid. Gunakan hanya huruf, angka, titik, underscore, atau dash (maksimal 64 karakter).');

            return self::FAILURE;
        }

        if (! in_array($bits, [2048, 4096], true)) {
            $this->error('Ukuran key tidak valid. Gunakan --bits=2048 atau --bits=4096.');

            return self::FAILURE;
        }

        $privatePath = $privateOut !== null ? $this->resolvePath($privateOut) : null;
        $publicPath = $publicOut !== null ? $this->resolvePath($publicOut) : null;

        if ($privatePath !== null && $publicPath !== null && $this->samePath($privatePath, $publicPath)) {
            $this->error('Path --private-out dan --public-out tidak boleh sama.');

            return self::FAILURE;
        }

        if (! $force) {
            foreach ([$privatePath, $publicPath] as $path) {
                if ($path !== null && file_exists($path)) {
                    $this->error('File sudah ada: '.$path.'. Gunakan --force untuk menimpa.');

                    return self::FAILURE;
                }
            }
        }

        $options = [
            'private_key_bits' => $bits,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $configPath = $this->resolveOpenSslConfig();

        if ($configPath !== null) {
            $options['config'] = $configPath;
        }

        $resource = @openssl_pkey_new($options);

        if ($resource === false) {
            $this->drainOpenSslErrors();
            $this->error('Gagal membuat RSA keypair. Pastikan ekstensi OpenSSL dan konfigurasi openssl.cnf tersedia.');

            return self::FAILURE;
        }

        $privateKey = '';

        if (@openssl_pkey_export($resource, $privateKey, null, $options) !== true || trim($privateKey) === '') {
            $this->drainOpenSslErrors();
            $this->error('Gagal mengekspor private key.');

            return self::FAILURE;
        }

        $details = @openssl_pkey_get_details($resource);
        $publicKey = is_array($details) ? (string) ($details['key'] ?? '') : '';

        if (trim($publicKey) === '') {
            $this->drainOpenSslErrors();
            $this->error('Gagal membaca public key dari keypair.');

            return self::FAILURE;
        }

        if (! $this->verifyPair($privateKey, $publicKey)) {
            $this->error('Verifikasi pasangan private/public key gagal.');

            return self::FAILURE;
        }

        try {
            if ($privatePath !== null) {
                $this->writeKeyFile($privatePath, $privateKey, 0600);
            }

            if ($publicPath !== null) {
                $this->writeKeyFile($publicPath, $publicKey, 0644);
            }
        } catch (Throwable) {
            $this->error('Gagal menulis file key. Periksa path dan izin direktori.');

            return self::FAILURE;
        }

        $privateJson = json_encode([$kid => $privateKey], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($privateJson === false) {
            $this->error('Gagal menyusun JSON private key.');

            return self::FAILURE;
        }

        $publicJson = json_encode([$kid => $publicKey], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($publicJson === false) {
            $this->error('Gagal menyusun JSON public key.');

            return self::FAILURE;
        }

        $this->warn('Simpan private key hanya di environment/secret manager Dashboard. Jangan commit atau bagikan nilainya.');

        if ($privatePath !== null) {
            $this->line('PRIVATE_KEY_FILE='.$privatePath);
        }

        if ($publicPath !== null) {
            $this->line('PUBLIC_KEY_FILE='.$publicPath);
        }

        $this->newLine();
        $this->line('DASHBOARD_ASSERTION_ACTIVE_KID='.$kid);
        $this->line("DASHBOARD_ASSERTION_PRIVATE_KEYS='".$privateJson."'");
        $this->line("DASHBOARD_ASSERTION_PUBLIC_KEYS='".$publicJson."'");

        return self::SUCCESS;
    }

    private function optionalPath(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $path = trim((string) $value);

        return $path === '' ? null : $path;
    }

    private function resolvePath(string $path): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/]{1,2})/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function samePath(string $left, string $right): bool
    {
        $normalize = static fn (string $path): string => strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, rtrim($path, '/\\')));

        return $normalize($left) === $normalize($right);
    }

    private function resolveOpenSslConfig(): ?string
    {
        $candidates = [
            getenv('OPENSSL_CONF'),
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            'C:/laragon/bin/git/mingw64/ssl/openssl.cnf',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function verifyPair(string $privateKey, string $publicKey): bool
    {
        $privateResource = @openssl_pkey_get_private($privateKey);

        if ($privateResource === false) {
            $this->drainOpenSslErrors();

            return false;
        }

        $payload = 'dashboard-assertion-keypair-check';
        $signature = '';

        if (@openssl_sign($payload, $signature, $privateResource, OPENSSL_ALGO_SHA256) !== true) {
            $this->drainOpenSslErrors();

            return false;
        }

        $verified = @openssl_verify($payload, $signature, $publicKey, OPENSSL_ALGO_SHA256);

        if ($verified !== 1) {
            $this->drainOpenSslErrors();

            return false;
        }

        return true;
    }

    private function writeKeyFile(string $path, string $contents, int $permissions): void
    {
        $directory = dirname($path);

        if (! is_dir($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write key file.');
        }

        @chmod($path, $permissions);
    }

    private function drainOpenSslErrors(): void
    {
        while (openssl_error_string() !== false) {
            // Drain OpenSSL errors without exposing key material.
        }
    }
}
