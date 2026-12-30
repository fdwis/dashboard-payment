<?php

namespace App\Console\Commands;

use App\Services\Sandbox\SandboxOutboxDispatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('sso:outbox:drain {--limit=100 : Maximum pending events to process}')]
#[Description('Process available pending dashboard sandbox outbox events')]
class DrainDashboardSandboxOutbox extends Command
{
    public function handle(SandboxOutboxDispatcher $dispatcher): int
    {
        $limitOption = (string) $this->option('limit');

        if (! ctype_digit($limitOption) || (int) $limitOption < 1) {
            $this->error('The --limit option must be a positive integer.');

            return self::INVALID;
        }

        if (config('sandbox_environment.backchannel.enabled') !== true) {
            $this->info('Sandbox backchannel is disabled; no outbox events were processed.');

            return self::SUCCESS;
        }

        try {
            $processed = $dispatcher->processPendingAvailable(min((int) $limitOption, 500));
        } catch (Throwable) {
            $this->error('Sandbox outbox drain failed.');

            return self::FAILURE;
        }

        $this->info('Processed '.$processed.' sandbox outbox event(s).');

        return self::SUCCESS;
    }
}
