<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class GatewaySchema
{
    /**
     * Create minimal existing Gateway-owned tables for the test database.
     *
     * Dashboard migrations never create or alter these tables in production;
     * this fixture only mirrors the shared database contract for tests.
     */
    public static function createExistingTables(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->string('role')->nullable();
                $table->string('status')->default('active');
                $table->string('account_type')->default('internal');
                $table->unsignedBigInteger('organization_id')->nullable();
                $table->string('organization_role')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table): void {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table): void {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->bigInteger('expiration')->index();
            });
        }

        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table): void {
                $table->string('key')->primary();
                $table->string('owner');
                $table->bigInteger('expiration')->index();
            });
        }

        if (! Schema::hasTable('sandbox_organization_links')) {
            Schema::create('sandbox_organization_links', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('production_organization_id')->unique('sandbox_organization_links_production_organization_id_unique');
                $table->unsignedBigInteger('sandbox_organization_id')->unique('sandbox_organization_links_sandbox_organization_id_unique');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sandbox_user_links')) {
            Schema::create('sandbox_user_links', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('production_user_id')->unique('sandbox_user_links_production_user_id_unique');
                $table->unsignedBigInteger('production_organization_id');
                $table->unsignedBigInteger('sandbox_user_id')->unique('sandbox_user_links_sandbox_user_id_unique');
                $table->dateTime('last_synced_at')->nullable();
                $table->timestamps();

                $table->index('production_organization_id', 'sandbox_user_links_production_organization_id_index');
            });
        }

        if (! Schema::hasTable('sandbox_handoff_codes')) {
            Schema::create('sandbox_handoff_codes', function (Blueprint $table): void {
                $table->id();
                $table->char('code_hash', 64)->unique('sandbox_handoff_codes_code_hash_unique');
                $table->unsignedBigInteger('production_user_id');
                $table->unsignedBigInteger('sandbox_user_id');
                $table->char('production_request_id', 36)->unique('sandbox_handoff_codes_production_request_id_unique');
                $table->dateTime('expires_at');
                $table->dateTime('consumed_at')->nullable();
                $table->timestamps();

                $table->index('expires_at', 'sandbox_handoff_codes_expires_at_index');
                $table->index(['sandbox_user_id', 'consumed_at'], 'sandbox_handoff_codes_user_consumed_index');
            });
        }

        if (! Schema::hasTable('sso_assertion_replays')) {
            Schema::create('sso_assertion_replays', function (Blueprint $table): void {
                $table->id();
                $table->string('issuer', 255);
                $table->char('jti', 36);
                $table->string('audience', 100);
                $table->dateTime('expires_at');
                $table->timestamp('created_at')->nullable()->useCurrent();

                $table->unique(['issuer', 'jti'], 'sso_assertion_replays_issuer_jti_unique');
                $table->index('expires_at', 'sso_assertion_replays_expires_at_index');
            });
        }

        if (! Schema::hasTable('sandbox_sso_events')) {
            Schema::create('sandbox_sso_events', function (Blueprint $table): void {
                $table->id();
                $table->char('event_id', 36)->unique('sandbox_sso_events_event_id_unique');
                $table->string('type', 50);
                $table->unsignedBigInteger('production_user_id');
                $table->unsignedBigInteger('sandbox_user_id')->nullable();
                $table->string('outcome', 30);
                $table->dateTime('processed_at')->nullable();
                $table->timestamps();

                $table->index(['production_user_id', 'type'], 'sandbox_sso_events_production_user_type_index');
                $table->index('created_at', 'sandbox_sso_events_created_at_index');
            });
        }

        if (! Schema::hasTable('sso_outbox_events')) {
            Schema::create('sso_outbox_events', function (Blueprint $table): void {
                $table->id();
                $table->char('event_id', 36)->unique('sso_outbox_events_event_id_unique');
                $table->string('type', 50);
                $table->unsignedBigInteger('production_user_id');
                $table->string('source', 20);
                $table->text('payload')->nullable();
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->dateTime('available_at')->useCurrent();
                $table->dateTime('processed_at')->nullable();
                $table->string('last_error', 500)->nullable();
                $table->timestamps();

                $table->index(['status', 'available_at'], 'sso_outbox_events_status_available_at_index');
                $table->index(['production_user_id', 'type'], 'sso_outbox_events_production_user_type_index');
                $table->index('created_at', 'sso_outbox_events_created_at_index');
            });
        }
    }
}
