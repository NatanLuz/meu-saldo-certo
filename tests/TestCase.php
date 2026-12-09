<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Tests\Support\TestDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        if (! $app->environment('testing')) {
            throw new RuntimeException('Tests require the testing environment. Clear cached production configuration.');
        }

        // RefreshDatabase can drop tables. Check the connection before it runs.
        TestDatabaseGuard::ensureDisposable(
            $config->get('database.connections.'.$config->get('database.default'), []),
            getenv('RUN_MYSQL_TESTS') === '1',
        );

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Asset compilation and real pages are exercised by the frontend build and browser checks.
        $this->withoutVite();
    }
}
