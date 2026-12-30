<?php

namespace App\Services\Sandbox;

use App\Jobs\SendSandboxSsoEvent;
use App\Models\SsoOutboxEvent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\QueueFake;
use InvalidArgumentException;
use Throwable;

class SandboxOutboxDispatcher
{
    public const MAX_ATTEMPTS = 8;

    /** @var list<int> */
    public const BACKOFF_SECONDS = [60, 300, 900, 3600, 10800, 21600, 43200, 86400];

    public function __construct(
        private readonly BridgeAssertionSigner $signer,
    ) {}

    public function dispatch(SsoOutboxEvent $event): void
    {
        if ($event->source !== SandboxOutboxWriter::SOURCE_DASHBOARD) {
            return;
        }

        $delaySeconds = $event->available_at !== null && $event->available_at->isFuture()
            ? max(0, (int) now()->diffInSeconds($event->available_at, false))
            : 0;

        SendSandboxSsoEvent::dispatch($event->id)
            ->delay(now()->addSeconds($delaySeconds))
            ->onQueue('sso-sync');
    }

    public function processPendingAvailable(int $limit = 100): int
    {
        if (config('sandbox_environment.backchannel.enabled') !== true) {
            return 0;
        }

        $ids = SsoOutboxEvent::query()
            ->where('source', SandboxOutboxWriter::SOURCE_DASHBOARD)
            ->where('status', 'pending')
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, min($limit, 500)))
            ->pluck('id');

        $processed = 0;

        foreach ($ids as $id) {
            $outcome = $this->deliverEvent((int) $id, respectAvailableAt: true);

            if (in_array($outcome, ['done', 'pending', 'failed'], true)) {
                $processed++;
            }
        }

        return $processed;
    }

    public function drain(int $limit = 100): int
    {
        return $this->processPendingAvailable($limit);
    }

    public function deliverEvent(int $eventId, bool $respectAvailableAt = false, bool $scheduleRetry = true): string
    {
        $claimed = DB::transaction(function () use ($eventId, $respectAvailableAt): ?SsoOutboxEvent {
            $event = SsoOutboxEvent::query()
                ->whereKey($eventId)
                ->lockForUpdate()
                ->first();

            if ($event === null
                || $event->source !== SandboxOutboxWriter::SOURCE_DASHBOARD
                || $event->status !== 'pending'
                || ($respectAvailableAt && $event->available_at !== null && $event->available_at->isFuture())) {
                return null;
            }

            $event->forceFill([
                'status' => 'processing',
                'attempts' => (int) $event->attempts + 1,
            ])->save();

            return $event->fresh();
        });

        if ($claimed === null) {
            return 'skipped';
        }

        try {
            $body = $this->buildRequestBody($claimed);
            $url = $this->eventsUrl();
            $target = $this->targetPath($url);
            $assertion = $this->signer->sign(
                (string) $claimed->production_user_id,
                'POST',
                $target,
                '',
                $body,
            );
        } catch (Throwable) {
            $this->markFailed($claimed, 'Sandbox bridge configuration is unavailable.');

            return 'failed';
        }

        $timeout = max(1, (int) config('sandbox_environment.bridge.timeout_seconds', 2));

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders(['X-Sandbox-Bridge-Assertion' => $assertion])
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (ConnectionException) {
            return $this->handleRetryableFailure(
                $claimed,
                'Sandbox backchannel request timed out or could not connect.',
                $scheduleRetry,
            );
        } catch (Throwable) {
            return $this->handleRetryableFailure(
                $claimed,
                'Sandbox backchannel request failed.',
                $scheduleRetry,
            );
        }

        $status = $response->status();

        if ($status >= 200 && $status <= 299) {
            $claimed->forceFill([
                'status' => 'done',
                'processed_at' => now(),
                'last_error' => null,
            ])->save();

            return 'done';
        }

        if ($status === 429 || $status >= 500) {
            return $this->handleRetryableFailure(
                $claimed,
                'Sandbox backchannel returned HTTP '.$status.'.',
                $scheduleRetry,
            );
        }

        $this->markFailed($claimed, 'Sandbox backchannel rejected event with HTTP '.$status.'.');

        return 'failed';
    }

    public function retryFailedEvent(int $eventId): SsoOutboxEvent
    {
        $event = SsoOutboxEvent::query()
            ->whereKey($eventId)
            ->where('source', SandboxOutboxWriter::SOURCE_DASHBOARD)
            ->first();

        if ($event === null) {
            throw new InvalidArgumentException('Outbox event not found.');
        }

        if ($event->status !== 'failed') {
            throw new InvalidArgumentException('Only failed outbox events can be retried.');
        }

        $event->forceFill([
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'processed_at' => null,
            'last_error' => null,
        ])->save();

        return $event->fresh();
    }

    private function buildRequestBody(SsoOutboxEvent $event): string
    {
        $payload = $event->payload;
        $payload = is_array($payload) ? $payload : [];
        $encodedPayload = $payload === [] ? new \stdClass : $payload;
        $occurredAt = $event->created_at?->toIso8601String() ?? now()->toIso8601String();

        return json_encode([
            'event_id' => (string) $event->event_id,
            'type' => (string) $event->type,
            'production_user_id' => (int) $event->production_user_id,
            'occurred_at' => $occurredAt,
            'payload' => $encodedPayload,
        ], JSON_THROW_ON_ERROR);
    }

    private function eventsUrl(): string
    {
        $portalUrl = config('sandbox_environment.portal_url');

        if (! is_string($portalUrl) || trim($portalUrl) === '') {
            throw new InvalidArgumentException('Sandbox portal URL is unavailable.');
        }

        return rtrim(trim($portalUrl), '/').'/internal/sso/events';
    }

    private function targetPath(string $url): string
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            throw new InvalidArgumentException('Sandbox portal URL is invalid.');
        }

        $path = is_string($parts['path'] ?? null) && $parts['path'] !== '' ? $parts['path'] : '/';
        $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== ''
            ? '?'.$parts['query']
            : '';

        return $path.$query;
    }

    private function handleRetryableFailure(SsoOutboxEvent $event, string $safeMessage, bool $scheduleRetry): string
    {
        $safeMessage = mb_substr($safeMessage, 0, 500);
        $attempts = (int) $event->attempts;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->markFailed($event, $safeMessage);

            return 'failed';
        }

        $delay = self::BACKOFF_SECONDS[$attempts - 1] ?? self::BACKOFF_SECONDS[count(self::BACKOFF_SECONDS) - 1];

        $event->forceFill([
            'status' => 'pending',
            'available_at' => now()->addSeconds($delay),
            'last_error' => $safeMessage,
        ])->save();

        if ($scheduleRetry && $this->canScheduleDelayedJob()) {
            SendSandboxSsoEvent::dispatch($event->id)
                ->delay(now()->addSeconds($delay))
                ->onQueue('sso-sync');
        }

        return 'pending';
    }

    private function markFailed(SsoOutboxEvent $event, string $safeMessage): void
    {
        $event->forceFill([
            'status' => 'failed',
            'last_error' => mb_substr($safeMessage, 0, 500),
        ])->save();
    }

    private function canScheduleDelayedJob(): bool
    {
        if (Queue::getFacadeRoot() instanceof QueueFake) {
            return true;
        }

        return config('queue.default') !== 'sync';
    }
}
