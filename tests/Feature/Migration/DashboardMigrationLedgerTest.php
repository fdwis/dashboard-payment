<?php

use App\Support\Migration\DashboardMigrationRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('migrator uses the dashboard migration repository and ledger', function () {
    expect(app('migration.repository'))->toBeInstanceOf(DashboardMigrationRepository::class);

    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    expect(Schema::hasTable('dashboard_migrations'))->toBeTrue();
    expect(Schema::hasTable('migrations'))->toBeFalse();
    expect(Schema::hasTable('users'))->toBeFalse();
    expect(Schema::hasTable('mfa_challenges'))->toBeTrue();
    expect(Schema::hasTable('email_change_requests'))->toBeTrue();
    expect(Schema::hasTable('login_attempts'))->toBeTrue();
    expect(Schema::hasTable('security_events'))->toBeTrue();

    $ran = DB::table('dashboard_migrations')->pluck('migration')->all();

    expect($ran)->toHaveCount(4);
    expect($ran)->toContain('2026_12_17_181151_create_mfa_challenges_table');
});

test('dashboard rollback only reverts dashboard migrations and ledger rows', function () {
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);

    expect(Schema::hasTable('mfa_challenges'))->toBeFalse();
    expect(Schema::hasTable('email_change_requests'))->toBeFalse();
    expect(Schema::hasTable('login_attempts'))->toBeFalse();
    expect(Schema::hasTable('security_events'))->toBeFalse();
    expect(Schema::hasTable('dashboard_migrations'))->toBeTrue();
    expect(DB::table('dashboard_migrations')->count())->toBe(0);
});

test('dashboard migrations do not touch an existing gateway migrations ledger', function () {
    Schema::create('migrations', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('migration');
        $table->integer('batch');
    });

    DB::table('migrations')->insert([
        'migration' => '2026_01_01_000000_gateway_existing_migration',
        'batch' => 1,
    ]);

    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    expect(DB::table('migrations')->pluck('migration')->all())
        ->toBe(['2026_01_01_000000_gateway_existing_migration']);
    expect(DB::table('dashboard_migrations')->count())->toBe(4);
});
