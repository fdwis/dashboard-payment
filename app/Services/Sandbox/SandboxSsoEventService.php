<?php

namespace App\Services\Sandbox;

use App\Exceptions\SandboxSsoEventException;
use App\Models\SandboxSsoEvent;
use App\Models\SandboxUserLink;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Support\GatewayPayload;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

class SandboxSsoEventService
{
    public const TYPE_USER_LOGOUT = 'user.logout';

    public const TYPE_USER_DEACTIVATED = 'user.deactivated';

    public const TYPE_USER_REACTIVATED = 'user.reactivated';

    public const TYPE_USER_PASSWORD_CHANGED = 'user.password_changed';

    public const TYPE_USER_PASSWORD_RESET = 'user.password_reset';

    public const OUTCOME_PROCESSED = 'processed';

    public const OUTCOME_IGNORED_UNLINKED = 'ignored_unlinked';

    public const OUTCOME_IGNORED_DUPLICATE = 'ignored_duplicate';

    public function __construct(
        private readonly SandboxInternalApiClient $client,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     * @return array{event_id: string, outcome: string}
     */
    public function handle(array $validated): array
    {
        $eventId = strtolower((string) $validated['event_id']);
        $type = (string) $validated['type'];
        $productionUserId = (int) $validated['production_user_id'];
        $payload = is_array($validated['payload'] ?? null) ? $validated['payload'] : [];

        $existing = $this->findEvent($eventId);

        if ($existing !== null) {
            return $this->duplicateResult($eventId, $existing, $type, $productionUserId);
        }

        try {
            return DB::transaction(function () use (
                $eventId,
                $type,
                $productionUserId,
                $payload,
            ): array {
                $existing = SandboxSsoEvent::query()
                    ->where('event_id', $eventId)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->duplicateResult($eventId, $existing, $type, $productionUserId);
                }

                $event = SandboxSsoEvent::query()->create([
                    'event_id' => $eventId,
                    'type' => $type,
                    'production_user_id' => $productionUserId,
                    'sandbox_user_id' => null,
                    'outcome' => self::OUTCOME_IGNORED_UNLINKED,
                    'processed_at' => null,
                ]);

                $link = SandboxUserLink::query()
                    ->where('production_user_id', $productionUserId)
                    ->lockForUpdate()
                    ->first();

                $user = $link instanceof SandboxUserLink
                    ? User::query()->lockForUpdate()->find($link->sandbox_user_id)
                    : null;

                if (! $link instanceof SandboxUserLink || ! $user instanceof User) {
                    return $this->markIgnoredUnlinked($event, $eventId);
                }

                $sandboxUserId = (int) $user->id;

                if ($type === self::TYPE_USER_DEACTIVATED || $type === self::TYPE_USER_REACTIVATED) {
                    $targetStatus = $type === self::TYPE_USER_DEACTIVATED
                        ? User::STATUS_INACTIVE
                        : User::STATUS_ACTIVE;

                    if (! $this->updateGatewayStatus($productionUserId, $sandboxUserId, $targetStatus)) {
                        return $this->markIgnoredUnlinked($event, $eventId);
                    }

                    $user->forceFill(['status' => $targetStatus])->save();
                }

                if ($type === self::TYPE_USER_LOGOUT || $type === self::TYPE_USER_DEACTIVATED) {
                    DB::table('sessions')
                        ->where('user_id', $sandboxUserId)
                        ->delete();
                }

                if ($type === self::TYPE_USER_PASSWORD_CHANGED || $type === self::TYPE_USER_PASSWORD_RESET) {
                    $passwordHash = (string) ($payload['password_hash'] ?? '');

                    if ($passwordHash === '') {
                        throw new SandboxSsoEventException(422, 'sandbox_validation_failed');
                    }

                    if (! hash_equals((string) $user->getRawOriginal('password'), $passwordHash)) {
                        User::query()
                            ->whereKey($user->id)
                            ->update(['password' => $passwordHash]);
                    }
                }

                $now = now();

                $link->forceFill(['last_synced_at' => $now])->save();
                $event->forceFill([
                    'sandbox_user_id' => $sandboxUserId,
                    'outcome' => self::OUTCOME_PROCESSED,
                    'processed_at' => $now,
                ])->save();

                return [
                    'event_id' => $eventId,
                    'outcome' => self::OUTCOME_PROCESSED,
                ];
            });
        } catch (SandboxSsoEventException $exception) {
            throw $exception;
        } catch (UniqueConstraintViolationException) {
            $existing = $this->findEvent($eventId);

            if ($existing !== null) {
                return $this->duplicateResult($eventId, $existing, $type, $productionUserId);
            }

            throw new SandboxSsoEventException(500, 'sandbox_event_processing_failed');
        } catch (GatewayException) {
            throw new SandboxSsoEventException(502, 'sandbox_gateway_unavailable');
        } catch (Throwable) {
            throw new SandboxSsoEventException(500, 'sandbox_event_processing_failed');
        }
    }

    private function updateGatewayStatus(int $productionUserId, int $sandboxUserId, string $status): bool
    {
        try {
            $response = $this->client->usersStatus([
                'production_user_id' => $productionUserId,
                'status' => $status,
            ]);
        } catch (GatewayException) {
            throw new SandboxSsoEventException(502, 'sandbox_gateway_unavailable');
        }

        $record = $this->payload->record($response->data ?? []);
        $gatewayStatus = $record['status'] ?? null;

        if ($gatewayStatus === self::OUTCOME_IGNORED_UNLINKED) {
            return false;
        }

        $gatewayUserId = isset($record['sandbox_user_id']) ? (int) $record['sandbox_user_id'] : 0;

        if ($gatewayUserId > 0 && $gatewayUserId !== $sandboxUserId) {
            throw new SandboxSsoEventException(502, 'sandbox_gateway_invalid_response');
        }

        if (! is_string($gatewayStatus) || $gatewayStatus !== $status) {
            throw new SandboxSsoEventException(502, 'sandbox_gateway_invalid_response');
        }

        return true;
    }

    private function findEvent(string $eventId): ?SandboxSsoEvent
    {
        return SandboxSsoEvent::query()
            ->where('event_id', $eventId)
            ->first();
    }

    /**
     * @return array{event_id: string, outcome: string}
     */
    private function markIgnoredUnlinked(SandboxSsoEvent $event, string $eventId): array
    {
        $event->forceFill([
            'sandbox_user_id' => null,
            'outcome' => self::OUTCOME_IGNORED_UNLINKED,
            'processed_at' => now(),
        ])->save();

        return [
            'event_id' => $eventId,
            'outcome' => self::OUTCOME_IGNORED_UNLINKED,
        ];
    }

    /**
     * @return array{event_id: string, outcome: string}
     */
    private function duplicateResult(
        string $eventId,
        SandboxSsoEvent $existing,
        string $type,
        int $productionUserId,
    ): array {
        if ($existing->outcome === self::OUTCOME_PROCESSED) {
            $sameEvent = $existing->type === $type
                && (int) $existing->production_user_id === $productionUserId;

            return [
                'event_id' => $eventId,
                'outcome' => $sameEvent
                    ? self::OUTCOME_IGNORED_DUPLICATE
                    : self::OUTCOME_PROCESSED,
            ];
        }

        return [
            'event_id' => $eventId,
            'outcome' => (string) $existing->outcome,
        ];
    }
}
