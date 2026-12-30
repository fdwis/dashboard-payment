<?php

namespace App\Jobs;

use App\Models\SsoOutboxEvent;
use App\Services\Sandbox\SandboxOutboxDispatcher;
use App\Services\Sandbox\SandboxOutboxWriter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendSandboxSsoEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 3600, 10800, 21600, 43200, 86400];

    public function __construct(public readonly int $eventId) {}

    public function handle(SandboxOutboxDispatcher $dispatcher): void
    {
        $dispatcher->deliverEvent($this->eventId);
    }

    public function failed(Throwable $exception): void
    {
        $event = SsoOutboxEvent::query()
            ->whereKey($this->eventId)
            ->where('source', SandboxOutboxWriter::SOURCE_DASHBOARD)
            ->first();

        if ($event === null || in_array($event->status, ['done', 'failed'], true)) {
            return;
        }

        $event->forceFill([
            'status' => 'failed',
            'last_error' => 'Sandbox outbox job failed.',
        ])->save();
    }
}
