<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportCleanedDatabase extends Command
{
    protected $signature = 'app:export-cleaned-db {--path=database/php_db_owner_cleaned.sql}';

    protected $description = 'Export cleaned php_db_owner schema and data to a standalone SQL file';

    public function handle(): int
    {
        $pdo = DB::connection()->getPdo();
        $tables = ['users', 'properties', 'bookings', 'settings'];
        $outputPath = base_path((string) $this->option('path'));

        $lines = [
            '-- Cleaned SQL Dump for Elite Operates (Laravel / php_db_owner)',
            '-- Generated: '.now()->toDateTimeString().' UTC',
            '',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            'SET FOREIGN_KEY_CHECKS = 0;',
            'START TRANSACTION;',
            'SET time_zone = "+00:00";',
            '',
        ];

        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';

            $lines[] = "-- --------------------------------------------------------";
            $lines[] = "-- Table structure for `{$table}`";
            $lines[] = "-- --------------------------------------------------------";
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
            $lines[] = $createSql.';';
            $lines[] = '';

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(\PDO::FETCH_ASSOC);
            if (count($rows) > 0) {
                $columns = array_keys($rows[0]);
                $colList = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
                $lines[] = "INSERT INTO `{$table}` ({$colList}) VALUES";

                $tuples = [];
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($columns as $col) {
                        $val = $row[$col];
                        $vals[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }
                    $tuples[] = '('.implode(', ', $vals).')';
                }

                $lines[] = implode(",\n", $tuples).';';
                $lines[] = '';
            }
        }

        $lines[] = 'COMMIT;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        file_put_contents($outputPath, implode("\n", $lines));

        $this->info("Exported cleaned SQL dump to: {$outputPath}");

        return self::SUCCESS;
    }
}
