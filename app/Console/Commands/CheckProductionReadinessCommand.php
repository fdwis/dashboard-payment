<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('dashboard:production-check')]
#[Description('Periksa kesiapan konfigurasi production Dashboard tanpa membocorkan secret')]
class CheckProductionReadinessCommand extends Command
{
    /**
     * @var array<int, array{label: string, passed: bool, detail: string}>
     */
    private array $results = [];

    public function handle(): int
    {
        $this->results = [];

        $this->check('APP_ENV production', config('app.env') === 'production', 'APP_ENV harus production.');
        $this->check('APP_DEBUG false', config('app.debug') === false, 'APP_DEBUG harus false.');
        $this->check('APP_KEY tersedia', is_string(config('app.key')) && trim((string) config('app.key')) !== '', 'APP_KEY wajib diisi.');
        $this->check('APP_URL HTTPS', $this->isHttpsUrl((string) config('app.url')), 'APP_URL harus menggunakan HTTPS.');

        $this->checkSession();
        $this->checkCache();
        $this->checkQueue();
        $this->checkMail();
        $this->checkGatewayAssertion();
        $this->checkRootUsers();
        $this->checkDatabase();

        $failed = collect($this->results)->where('passed', false)->count();
        $passed = count($this->results) - $failed;

        $this->newLine();
        $this->line(sprintf('Production readiness: %d passed, %d failed.', $passed, $failed));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function check(string $label, bool $passed, string $failureDetail): void
    {
        $this->results[] = [
            'label' => $label,
            'passed' => $passed,
            'detail' => $passed ? 'OK' : $failureDetail,
        ];

        $this->line(sprintf('[%s] %s%s', $passed ? 'PASS' : 'FAIL', $label, $passed ? '' : ' — '.$failureDetail));
    }

    private function checkSession(): void
    {
        $this->check(
            'Session database',
            config('session.driver') === 'database',
            'SESSION_DRIVER harus database.',
        );
        $this->check(
            'Session cookie unik',
            is_string(config('session.cookie')) && trim((string) config('session.cookie')) !== '',
            'SESSION_COOKIE wajib diisi.',
        );
        $this->check(
            'Session cookie secure',
            config('session.secure') === true,
            'SESSION_SECURE_COOKIE harus true.',
        );
    }

    private function checkCache(): void
    {
        $this->check(
            'Cache database',
            config('cache.default') === 'database',
            'CACHE_STORE harus database untuk replay protection.',
        );
        $this->check(
            'Cache prefix unik',
            is_string(config('cache.prefix')) && trim((string) config('cache.prefix')) !== '',
            'CACHE_PREFIX wajib diisi.',
        );
    }

    private function checkQueue(): void
    {
        $queueConnection = (string) config('queue.default', '');
        $queueDriver = (string) config('queue.connections.'.$queueConnection.'.driver', '');

        $this->check(
            'Queue connection production',
            $queueConnection !== '' && ! in_array($queueDriver, ['sync', 'null'], true),
            'QUEUE_CONNECTION tidak boleh sync/null untuk worker email production.',
        );

        $mailQueue = (string) config('dashboard.mail.queue', '');
        $queueDashboardMail = (string) config('queue.dashboard_mail.queue', '');

        $this->check(
            'Queue email dashboard-mail',
            $mailQueue !== '' && $mailQueue === $queueDashboardMail,
            'DASHBOARD_MAIL_QUEUE harus konsisten antara config dashboard dan queue.',
        );
    }

    private function checkMail(): void
    {
        $mailer = (string) config('mail.default', '');
        $fromAddress = (string) config('mail.from.address', '');

        $this->check(
            'Mailer production',
            $mailer !== '' && ! in_array($mailer, ['log', 'array', 'null'], true),
            'MAIL_MAILER production tidak boleh log/array/null.',
        );
        $this->check(
            'Alamat pengirim email valid',
            filter_var($fromAddress, FILTER_VALIDATE_EMAIL) !== false && strtolower($fromAddress) !== 'hello@example.com',
            'MAIL_FROM_ADDRESS harus alamat production yang valid.',
        );
    }

    private function checkGatewayAssertion(): void
    {
        $baseUrl = (string) config('gateway.base_url', '');
        $this->check(
            'Gateway base URL HTTPS',
            $this->isHttpsUrl($baseUrl),
            'PAYMENT_GATEWAY_BASE_URL harus menggunakan HTTPS.',
        );

        $this->check(
            'Assertion issuer/audience',
            trim((string) config('gateway.assertion.issuer', '')) !== ''
                && trim((string) config('gateway.assertion.audience', '')) !== '',
            'DASHBOARD_ASSERTION_ISSUER dan AUDIENCE wajib diisi.',
        );

        $activeKid = (string) config('gateway.assertion.active_kid', '');
        $privateKeys = config('gateway.assertion.private_keys', []);
        $hasKey = $activeKid !== '' && is_array($privateKeys) && isset($privateKeys[$activeKid]) && is_string($privateKeys[$activeKid]);

        $this->check(
            'Assertion active kid tersedia',
            $hasKey,
            'DASHBOARD_ASSERTION_ACTIVE_KID harus memiliki private key yang sesuai.',
        );

        $validKey = false;

        if ($hasKey) {
            $key = @openssl_pkey_get_private($privateKeys[$activeKid]);
            $validKey = $key !== false;

            while (openssl_error_string() !== false) {
                // Drain OpenSSL errors without exposing key details.
            }
        }

        $this->check('Assertion private key valid', $validKey, 'Private key assertion tidak dapat dibaca.');

        $ttl = (int) config('gateway.assertion.ttl_seconds', 0);
        $this->check(
            'Assertion TTL 1-60 detik',
            $ttl >= 1 && $ttl <= 60,
            'DASHBOARD_ASSERTION_TTL_SECONDS harus antara 1 dan 60 detik.',
        );
        $this->check('Gateway retry delay valid', (int) config('gateway.retry.delay_ms', 100) >= 0, 'PAYMENT_GATEWAY_RETRY_DELAY_MS tidak valid.');
        $this->check('Gateway GET retry valid', (int) config('gateway.retry.get_attempts', 2) >= 1, 'PAYMENT_GATEWAY_GET_ATTEMPTS minimal 1.');
    }

    private function checkRootUsers(): void
    {
        $rootIds = config('dashboard.root_user_ids', []);
        $validIds = is_array($rootIds)
            ? array_values(array_filter($rootIds, fn (mixed $id): bool => is_int($id) && $id > 0))
            : [];

        $this->check(
            'DASHBOARD_ROOT_USER_IDS nonempty',
            $validIds !== [] && count($validIds) === count($rootIds),
            'DASHBOARD_ROOT_USER_IDS harus berisi daftar ID positif yang valid.',
        );

        if ($validIds === []) {
            return;
        }

        try {
            $activeRoot = DB::table('users')
                ->whereIn('id', $validIds)
                ->where('status', 'active')
                ->where('account_type', 'internal')
                ->where('role', 'super-admin')
                ->exists();
        } catch (Throwable) {
            $activeRoot = false;
        }

        $this->check(
            'Root user aktif ditemukan',
            $activeRoot,
            'Minimal satu DASHBOARD_ROOT_USER_IDS harus menunjuk internal super-admin aktif.',
        );
    }

    private function checkDatabase(): void
    {
        $connected = false;

        try {
            DB::select('select 1');
            $connected = true;
        } catch (Throwable) {
            $connected = false;
        }

        $this->check('Database dapat dijangkau', $connected, 'Koneksi database gagal.');

        if (! $connected) {
            return;
        }

        $requiredTables = [
            'users',
            'sessions',
            'password_reset_tokens',
            'dashboard_migrations',
            'mfa_challenges',
            'email_change_requests',
            'login_attempts',
            'security_events',
        ];

        if (config('cache.default') === 'database') {
            $requiredTables[] = (string) config('cache.stores.database.table', 'cache');
        }

        $sessionTable = (string) config('session.table', 'sessions');
        $requiredTables[] = $sessionTable;

        $queueConnection = (string) config('queue.default', '');
        $queueDriver = (string) config('queue.connections.'.$queueConnection.'.driver', '');

        if ($queueDriver === 'database') {
            $queueTable = (string) config('queue.connections.'.$queueConnection.'.table', 'jobs');
            $requiredTables[] = $queueTable;
        }

        $requiredTables = array_values(array_unique($requiredTables));

        foreach ($requiredTables as $table) {
            $this->check(
                'Tabel '.$table.' tersedia',
                Schema::hasTable($table),
                'Tabel wajib '.$table.' tidak ditemukan.',
            );
        }
    }

    private function isHttpsUrl(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $parts = parse_url($value);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && trim((string) ($parts['host'] ?? '')) !== '';
    }
}
