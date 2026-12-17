<?php

namespace App\Support\Migration;

use Illuminate\Database\Migrations\DatabaseMigrationRepository;

class DashboardMigrationRepository extends DatabaseMigrationRepository
{
    public function __construct($resolver, string $table = 'dashboard_migrations')
    {
        parent::__construct($resolver, $table);
    }
}
