<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    public function createApplication()
    {
        $app = parent::createApplication();

        // Never let tests touch a non-test database, e.g. if .env.testing is missing and .env got loaded instead.
        $database = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');
        if ($app->environmentFile() !== '.env.testing' || ! str_ends_with($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against database \"{$database}\". Create .env.testing (see .env.testing.example) with a database name ending in \"_test\", then run bin/setup-test-db.");
        }

        return $app;
    }
}
