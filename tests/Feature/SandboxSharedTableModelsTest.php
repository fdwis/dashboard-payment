<?php

use App\Models\SandboxHandoffCode;
use App\Models\SandboxOrganizationLink;
use App\Models\SandboxSsoEvent;
use App\Models\SandboxUserLink;
use App\Models\SsoAssertionReplay;
use App\Models\SsoOutboxEvent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('sandbox link models enforce unique mappings and expose scalar casts', function (): void {
    $user = User::factory()->create();

    $organizationLink = SandboxOrganizationLink::query()->create([
        'production_organization_id' => '1001',
        'sandbox_organization_id' => '2001',
    ]);

    expect($organizationLink->production_organization_id)->toBe(1001)
        ->and($organizationLink->sandbox_organization_id)->toBe(2001)
        ->and($organizationLink->getTable())->toBe('sandbox_organization_links');

    expect(fn () => SandboxOrganizationLink::query()->create([
        'production_organization_id' => 1001,
        'sandbox_organization_id' => 2002,
    ]))->toThrow(QueryException::class);

    $userLink = SandboxUserLink::query()->create([
        'production_user_id' => 3001,
        'production_organization_id' => 1001,
        'sandbox_user_id' => $user->id,
        'last_synced_at' => now(),
    ]);

    expect($userLink->sandboxUser->is($user))->toBeTrue()
        ->and($userLink->last_synced_at)->not->toBeNull()
        ->and($userLink->getTable())->toBe('sandbox_user_links');

    expect(fn () => SandboxUserLink::query()->create([
        'production_user_id' => 3001,
        'production_organization_id' => 1001,
        'sandbox_user_id' => User::factory()->create()->id,
    ]))->toThrow(QueryException::class);
});

test('sandbox handoff codes hide hashes, cast timestamps, and enforce uniqueness', function (): void {
    $user = User::factory()->create();
    $handoff = SandboxHandoffCode::query()->create([
        'code_hash' => hash('sha256', 'handoff-code'),
        'production_user_id' => 4001,
        'sandbox_user_id' => $user->id,
        'production_request_id' => (string) Str::uuid(),
        'expires_at' => now()->addMinute(),
    ]);

    expect($handoff->sandboxUser->is($user))->toBeTrue()
        ->and($handoff->expires_at)->not->toBeNull()
        ->and($handoff->consumed_at)->toBeNull()
        ->and($handoff->getTable())->toBe('sandbox_handoff_codes')
        ->and($handoff->toArray())->not->toHaveKey('code_hash');

    expect(fn () => SandboxHandoffCode::query()->create([
        'code_hash' => $handoff->code_hash,
        'production_user_id' => 4002,
        'sandbox_user_id' => $user->id,
        'production_request_id' => (string) Str::uuid(),
        'expires_at' => now()->addMinute(),
    ]))->toThrow(QueryException::class);

    expect(fn () => SandboxHandoffCode::query()->create([
        'code_hash' => hash('sha256', 'another-code'),
        'production_user_id' => 4002,
        'sandbox_user_id' => $user->id,
        'production_request_id' => $handoff->production_request_id,
        'expires_at' => now()->addMinute(),
    ]))->toThrow(QueryException::class);
});

test('sso assertion replays enforce issuer and jti uniqueness', function (): void {
    $replay = SsoAssertionReplay::query()->create([
        'issuer' => 'dashboard-production',
        'jti' => (string) Str::uuid(),
        'audience' => 'sandbox-dashboard-internal',
        'expires_at' => now()->addMinute(),
    ]);

    expect($replay->fresh()->created_at)->not->toBeNull()
        ->and($replay->expires_at)->not->toBeNull()
        ->and($replay->getTable())->toBe('sso_assertion_replays');

    expect(fn () => SsoAssertionReplay::query()->create([
        'issuer' => $replay->issuer,
        'jti' => $replay->jti,
        'audience' => $replay->audience,
        'expires_at' => now()->addMinute(),
    ]))->toThrow(QueryException::class);

    $otherIssuer = SsoAssertionReplay::query()->create([
        'issuer' => 'other-issuer',
        'jti' => $replay->jti,
        'audience' => $replay->audience,
        'expires_at' => now()->addMinute(),
    ]);

    expect($otherIssuer->exists)->toBeTrue();
});

test('sandbox sso events and encrypted outbox payloads persist with required casts', function (): void {
    $user = User::factory()->create();

    $ssoEvent = SandboxSsoEvent::query()->create([
        'event_id' => (string) Str::uuid(),
        'type' => 'user.logout',
        'production_user_id' => 5001,
        'sandbox_user_id' => $user->id,
        'outcome' => 'processed',
        'processed_at' => now(),
    ]);

    expect($ssoEvent->sandboxUser->is($user))->toBeTrue()
        ->and($ssoEvent->processed_at)->not->toBeNull()
        ->and($ssoEvent->getTable())->toBe('sandbox_sso_events');

    expect(fn () => SandboxSsoEvent::query()->create([
        'event_id' => $ssoEvent->event_id,
        'type' => 'user.logout',
        'production_user_id' => 5001,
        'outcome' => 'processed',
    ]))->toThrow(QueryException::class);

    $outbox = SsoOutboxEvent::query()->create([
        'event_id' => (string) Str::uuid(),
        'type' => 'user.password_changed',
        'production_user_id' => $user->id,
        'source' => 'dashboard',
        'payload' => ['password_hash' => 'secret-bcrypt-hash'],
    ]);

    $fresh = $outbox->fresh();

    expect($fresh->payload)->toBe(['password_hash' => 'secret-bcrypt-hash'])
        ->and($fresh->status)->toBe('pending')
        ->and($fresh->attempts)->toBe(0)
        ->and($fresh->available_at)->not->toBeNull()
        ->and($fresh->productionUser->is($user))->toBeTrue()
        ->and($fresh->getTable())->toBe('sso_outbox_events');

    $rawPayload = DB::table('sso_outbox_events')->where('id', $outbox->id)->value('payload');

    expect($rawPayload)->not->toContain('secret-bcrypt-hash');

    expect(fn () => SsoOutboxEvent::query()->create([
        'event_id' => $outbox->event_id,
        'type' => 'user.logout',
        'production_user_id' => $user->id,
        'source' => 'dashboard',
    ]))->toThrow(QueryException::class);
});
