<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests;

use Laravel\Mcp\Server\McpServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Override;
use Vtech9\Sommelier\SommelierServiceProvider;

abstract class TestCase extends Orchestra
{
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [McpServiceProvider::class, SommelierServiceProvider::class];
    }

    #[Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/migrations');
    }
}
