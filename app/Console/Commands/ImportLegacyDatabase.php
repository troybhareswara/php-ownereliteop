<?php

namespace App\Console\Commands;

use Database\Seeders\LegacyDatabaseSeeder;
use Illuminate\Console\Command;

class ImportLegacyDatabase extends Command
{
    protected $signature = 'app:import-legacy-db';

    protected $description = 'Import and normalize legacy u317479555_db_owner SQL dump into the current database';

    public function handle(): int
    {
        $seeder = new LegacyDatabaseSeeder();
        $seeder->setCommand($this);
        $seeder->run();

        return self::SUCCESS;
    }
}
