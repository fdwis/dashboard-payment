<?php

use App\Models\EmailChangeRequest;
use App\Models\LoginAttempt;
use App\Models\MfaChallenge;
use App\Models\SecurityEvent;
use App\Models\User;

function architecturePhpFiles(string $directory): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

test('only approved dashboard models exist', function () {
    $expected = [
        'EmailChangeRequest' => 'email_change_requests',
        'LoginAttempt' => 'login_attempts',
        'MfaChallenge' => 'mfa_challenges',
        'SecurityEvent' => 'security_events',
        'User' => 'users',
    ];

    $files = glob(app_path('Models/*.php')) ?: [];
    $models = [];

    foreach ($files as $file) {
        $name = basename($file, '.php');
        $class = 'App\\Models\\'.$name;
        $models[$name] = (new $class)->getTable();
    }

    expect(array_keys($models))->toEqualCanonicalizing(array_keys($expected));

    foreach ($expected as $model => $table) {
        expect($models[$model])->toBe($table);
    }

    expect((new EmailChangeRequest)->getTable())->toBe('email_change_requests');
    expect((new LoginAttempt)->getTable())->toBe('login_attempts');
    expect((new MfaChallenge)->getTable())->toBe('mfa_challenges');
    expect((new SecurityEvent)->getTable())->toBe('security_events');
});

test('application code does not write directly to gateway domain tables', function () {
    $allowedTables = [
        'users',
        'sessions',
        'password_reset_tokens',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'dashboard_migrations',
        'mfa_challenges',
        'email_change_requests',
        'login_attempts',
        'security_events',
    ];

    $forbiddenDomainTables = [
        'organizations',
        'oauth_clients',
        'referal_clients',
        'referral_clients',
        'referral_notify_configs',
        'webhook_keys',
        'ip_whitelists',
        'notify_logs',
        'tagihans',
        'pembayarans',
        'transactions',
        'logs',
        'audit_logs',
    ];

    $violations = [];

    foreach (architecturePhpFiles(app_path()) as $file) {
        $contents = (string) file_get_contents($file);

        if (preg_match_all("/DB::table\s*\(\s*['\"]([^'\"]+)['\"]\s*\)/", $contents, $matches) > 0) {
            foreach ($matches[1] as $table) {
                if (! in_array($table, $allowedTables, true)) {
                    $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' writes DB::table('.$table.')';
                }
            }
        }

        if (preg_match_all("/->from\s*\(\s*['\"]([^'\"]+)['\"]\s*\)/", $contents, $matches) > 0) {
            foreach ($matches[1] as $table) {
                if (! in_array($table, $allowedTables, true)) {
                    $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' reads/writes ->from('.$table.')';
                }
            }
        }

        if (preg_match_all("/Schema::(?:create|table|dropIfExists|drop|rename)\s*\(\s*['\"]([^'\"]+)['\"]\s*\)/", $contents, $matches) > 0) {
            foreach ($matches[1] as $table) {
                if (! in_array($table, $allowedTables, true)) {
                    $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' alters schema for '.$table;
                }
            }
        }

        if (preg_match('/DB::table\s*\(\s*\$/', $contents) === 1) {
            $allowedDynamic = str_ends_with(str_replace('\\', '/', $file), 'app/Services/Auth/SessionSecurityService.php');
            if (! $allowedDynamic) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' uses dynamic DB::table() outside allowed session service';
            }
        }

        foreach ($forbiddenDomainTables as $forbiddenTable) {
            $pattern = "/(?:DB::table|Schema::(?:create|table|dropIfExists|drop|rename)|->from)\s*\(\s*['\"]".preg_quote($forbiddenTable, '/')."['\"]/";

            if (preg_match($pattern, $contents) === 1) {
                $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' references forbidden domain table '.$forbiddenTable;
            }
        }
    }

    expect($violations)->toBe([]);
});

test('dashboard migrations only target dashboard auth tables', function () {
    $allowedMigrationTables = [
        'mfa_challenges',
        'email_change_requests',
        'login_attempts',
        'security_events',
        'dashboard_migrations',
    ];

    $foundTables = [];
    $files = glob(database_path('migrations/*.php')) ?: [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (preg_match_all("/Schema::(?:create|table|dropIfExists|drop|rename)\s*\(\s*['\"]([^'\"]+)['\"]/", $contents, $matches) > 0) {
            foreach ($matches[1] as $table) {
                $foundTables[] = $table;
                expect(in_array($table, $allowedMigrationTables, true))
                    ->toBeTrue(basename($file).' targets disallowed table '.$table);
            }
        }

        expect($contents)->not->toMatch('/Schema::(?:create|table|dropIfExists|drop|rename)\s*\(\s*[\'"]users[\'"]/');
    }

    expect($foundTables)->toContain(
        'mfa_challenges',
        'email_change_requests',
        'login_attempts',
        'security_events',
    );
    expect(config('database.migrations.table'))->toBe('dashboard_migrations');
});

test('admin and portal domain services use gateway calls instead of direct database writes', function () {
    $directories = [
        app_path('Services/Admin'),
        app_path('Services/Portal'),
        app_path('Http/Controllers/Admin'),
        app_path('Http/Controllers/Portal'),
    ];

    $violations = [];

    foreach ($directories as $directory) {
        $isDomainService = str_contains(str_replace('\\', '/', $directory), '/Services/');

        foreach (architecturePhpFiles($directory) as $file) {
            $contents = (string) file_get_contents($file);
            $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);

            foreach ([
                'Illuminate\\Support\\Facades\\DB',
                'Illuminate\\Support\\Facades\\Schema',
                'Illuminate\\Database\\Eloquent\\Model',
            ] as $forbiddenImport) {
                if (str_contains($contents, 'use '.$forbiddenImport.';')) {
                    $violations[] = $relative.' imports '.$forbiddenImport;
                }
            }

            $patterns = [
                'DB::',
                'Schema::',
                '::create(',
                '->save(',
                '->forceFill(',
                '->increment(',
                '->insert(',
                '->upsert(',
                '->truncate(',
            ];

            if ($isDomainService) {
                $patterns[] = '->update(';
            }

            foreach ($patterns as $pattern) {
                if (str_contains($contents, $pattern)) {
                    $violations[] = $relative.' contains forbidden direct write pattern '.$pattern;
                }
            }

            if ($isDomainService && str_contains($contents, '->delete(')) {
                $lines = preg_split('/\R/', $contents) ?: [];
                foreach ($lines as $line) {
                    if (str_contains($line, '->delete(') && ! str_contains($line, '->gateway->delete(')) {
                        $violations[] = $relative.' contains non-gateway ->delete() call';
                    }
                }
            }
        }
    }

    expect($violations)->toBe([]);
});

test('dashboard only writes approved users columns', function () {
    $user = new User;

    expect($user->getFillable())->toEqualCanonicalizing(['name', 'email', 'password']);
    expect($user->getHidden())->toContain('password', 'remember_token');

    $forbiddenColumns = ['role', 'status', 'account_type', 'organization_id', 'organization_role'];
    $allowedUserForceFillColumns = ['email', 'email_verified_at', 'remember_token', 'password', 'name'];

    $violations = [];

    foreach (architecturePhpFiles(app_path()) as $file) {
        $contents = (string) file_get_contents($file);
        $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);

        if (preg_match_all('/(?:\$user|\$lockedUser|\$target)->(role|status|account_type|organization_id|organization_role)\s*=(?!=)/', $contents, $matches) > 0) {
            $violations[] = $relative.' assigns protected user columns: '.implode(', ', $matches[1]);
        }

        if (preg_match('/User::(?:create|insert|update|destroy)\s*\(/', $contents) === 1) {
            $violations[] = $relative.' uses direct User mass-write helper';
        }

        if (preg_match_all('/(?:\$user|\$lockedUser)->forceFill\s*\(\s*\[(.*?)\]\s*\)/s', $contents, $matches) > 0) {
            foreach ($matches[1] as $arrayBody) {
                preg_match_all("/['\"]([^'\"]+)['\"]\s*=>/", $arrayBody, $keys);
                foreach ($keys[1] as $column) {
                    if (in_array($column, $forbiddenColumns, true) || ! in_array($column, $allowedUserForceFillColumns, true)) {
                        $violations[] = $relative.' force-fills disallowed user column '.$column;
                    }
                }
            }
        }
    }

    expect($violations)->toBe([]);
});
