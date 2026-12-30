<?php

namespace App\Console\Commands;

use App\Models\SandboxUserLink;
use App\Models\User;
use App\Support\SandboxEnvironmentGate;
use Illuminate\Console\Attributes\Aliases;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('sandbox:create-platform-admin
    {--name= : Nama akun platform admin sandbox}
    {--email= : Email akun platform admin sandbox (wajib)}
    {--password= : Password awal (opsional; jika kosong dibuat acak aman)}')]
#[Aliases([
    'sandbox:platform-admin',
    'sandbox:create-admin',
    'dashboard:create-sandbox-admin',
])]
#[Description('Buat akun platform admin sandbox yang terpisah dari production')]
class CreateSandboxPlatformAdminCommand extends Command
{
    public function handle(): int
    {
        if (! $this->sandboxContextActive()) {
            $this->error('Command ini hanya dapat dijalankan di environment sandbox.');

            return self::INVALID;
        }

        $email = strtolower(trim((string) $this->option('email')));

        if ($email === '') {
            $this->error('Email wajib diisi melalui opsi --email.');

            return self::INVALID;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            $this->error('Format email tidak valid.');

            return self::INVALID;
        }

        $name = trim((string) $this->option('name'));

        if ($name === '') {
            $name = 'Platform Admin Sandbox';
        }

        if (strlen($name) > 255) {
            $this->error('Nama maksimal 255 karakter.');

            return self::INVALID;
        }

        $providedPassword = $this->option('password');
        $password = is_string($providedPassword) ? $providedPassword : '';
        $generatedPassword = false;

        if ($password === '') {
            $password = $this->generatePassword();
            $generatedPassword = true;
        }

        $min = max(8, (int) config('dashboard.password.min_length', 8));
        $max = max($min, (int) config('dashboard.password.max_length', 255));

        if (strlen($password) < $min || strlen($password) > $max) {
            $this->error("Password harus antara {$min} dan {$max} karakter.");

            return self::INVALID;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Email sudah digunakan oleh akun lain.');

            return self::FAILURE;
        }

        try {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'account_type' => User::ACCOUNT_TYPE_INTERNAL,
                'organization_id' => null,
                'organization_role' => null,
                'remember_token' => null,
            ])->save();
        } catch (Throwable) {
            $this->error('Gagal membuat akun platform admin sandbox.');

            return self::FAILURE;
        }

        if (SandboxUserLink::query()->where('sandbox_user_id', $user->id)->exists()) {
            $this->error('Akun platform admin sandbox tidak boleh tertaut ke production.');

            return self::FAILURE;
        }

        $this->info('Akun platform admin sandbox berhasil dibuat.');
        $this->line('PLATFORM_ADMIN_USER_ID='.$user->id);
        $this->line('PLATFORM_ADMIN_EMAIL='.$email);
        $this->line('PLATFORM_ADMIN_ROLE='.User::ROLE_SUPER_ADMIN);

        if ($generatedPassword) {
            $this->warn('Simpan password awal ini sekarang. Password hanya ditampilkan sekali dan tidak disimpan dalam bentuk plaintext.');
            $this->line('PLATFORM_ADMIN_PASSWORD='.$password);
        }

        return self::SUCCESS;
    }

    private function sandboxContextActive(): bool
    {
        if (! in_array(app()->environment(), ['sandbox', 'testing'], true)) {
            return false;
        }

        return SandboxEnvironmentGate::active();
    }

    private function generatePassword(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    }
}
