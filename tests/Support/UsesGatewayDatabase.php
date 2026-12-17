<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait UsesGatewayDatabase
{
    use RefreshDatabase {
        refreshDatabase as protected refreshDatabaseBase;
    }

    public function refreshDatabase(): void
    {
        $this->refreshDatabaseBase();

        GatewaySchema::createExistingTables();
    }
}
