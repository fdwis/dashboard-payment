<?php

namespace App\Console\Commands;

use App\Models\SsoOutboxEvent;
use App\Services\Sandbox\SandboxOutboxDispatcher;
use App\Services\Sandbox\SandboxOutboxWriter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

#[Signature('sso:outbox:retry {id : Outbox event ID or event_id}')]
#[Description('Reset a failed dashboard sandbox outbox event to pending for manual retry')]
class RetryDashboardSandboxOutboxEvent extends Command
{
    public function handle(SandboxOutboxDispatcher $dispatcher): int
    {
        $id = trim((string) $this->argument('id'));

        if (ctype_digit($id) && (int) $id > 0) {
            $eventId = (int) $id;
        } elseif (Str::isUuid($id)) {
            $event = SsoOutboxEvent::query()
                ->where('source', SandboxOutboxWriter::SOURCE_DASHBOARD)
                ->where('event_id', $id)
                ->first();

            if ($event === null) {
                $this->error('Outbox event not found.');

                return self::FAILURE;
            }

            $eventId = (int) $event->id;
        } else {
            $this->error('The id argument must be a positive event ID or UUID.');

            return self::INVALID;
        }

        try {
            $event = $dispatcher->retryFailedEvent($eventId);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Outbox event '.$event->id.' reset to pending.');

        return self::SUCCESS;
    }
}
