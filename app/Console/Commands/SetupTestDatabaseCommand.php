<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recreates the test database from scratch. Guarded so it can only ever run
 * against a "_test" database configured in .env.testing.
 */
class SetupTestDatabaseCommand extends Command
{
    protected $signature = 'test-db:setup';

    protected $description = 'Wipe the test database and rerun all migrations (only with --env=testing)';

    public function handle(): int
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! app()->environment('testing') || app()->environmentFile() !== '.env.testing') {
            $this->error('Refusing to run outside the testing environment. Use bin/setup-test-db (or pass --env=testing with a .env.testing file).');

            return self::FAILURE;
        }

        if (! preg_match('/^\w+_test$/', $database)) {
            $this->error("Refusing to wipe database \"{$database}\": the test database name must end in \"_test\".");

            return self::FAILURE;
        }

        // Create the database if it doesn't exist yet, connecting without selecting one.
        config(["database.connections.{$connection}.database" => null]);
        DB::purge($connection);
        DB::statement("CREATE DATABASE IF NOT EXISTS `{$database}`");
        config(["database.connections.{$connection}.database" => $database]);
        DB::purge($connection);

        $this->info("Rebuilding test database \"{$database}\"...");

        return $this->call('migrate:fresh', ['--force' => true]);
    }
}
