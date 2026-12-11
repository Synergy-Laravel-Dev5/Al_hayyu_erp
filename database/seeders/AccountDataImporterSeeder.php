<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AccountDataImporterSeeder extends Seeder
{
    public function run(): void
    {
        $sqlPath = 'C:\\Users\\Arsal\\Downloads\\al_hayyu (3) (1).sql';
        if (!File::exists($sqlPath)) {
            $this->command->warn("SQL file not found at: {$sqlPath}");
            return;
        }

        $this->command->info("Reading SQL dump from {$sqlPath}...");
        $sql = File::get($sqlPath);

        // Extract all INSERT INTO statements
        preg_match_all('/INSERT INTO `([^`]+)` \((.*?)\) VALUES\s*(.*?);/s', $sql, $matches, PREG_SET_ORDER);

        $this->command->info("Found " . count($matches) . " INSERT statements to process.");

        $tableMap = [
            'users'           => 'account_users',
            'roles'           => 'account_roles',
            'clients'         => 'account_clients',
            'client_payments' => 'account_client_payments',
            'user_activities' => 'account_user_activities',
        ];

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        foreach ($matches as $match) {
            $tableName = $match[1];
            $columns = $match[2];
            $values = $match[3];

            // Ignore system tables
            if (in_array($tableName, ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'])) {
                continue;
            }

            $targetTable = $tableMap[$tableName] ?? $tableName;

            $insertSql = "INSERT IGNORE INTO `{$targetTable}` ({$columns}) VALUES {$values};";

            try {
                DB::unprepared($insertSql);
                $this->command->info("Imported data into `{$targetTable}`.");
            } catch (\Throwable $e) {
                $this->command->error("Error inserting into `{$targetTable}`: " . $e->getMessage());
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info("Data import completed successfully!");
    }
}