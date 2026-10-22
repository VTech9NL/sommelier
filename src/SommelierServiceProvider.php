<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use Illuminate\Support\ServiceProvider;
use Vtech9\Sommelier\Anonymous\CacheAnonymousStore;
use Vtech9\Sommelier\Console\HealthCommand;
use Vtech9\Sommelier\Console\MakeScenarioCommand;
use Vtech9\Sommelier\Console\ScenarioCommand;
use Vtech9\Sommelier\Console\SyncItemsCommand;
use Vtech9\Sommelier\Console\SyncUsersCommand;
use Vtech9\Sommelier\Contracts\AnonymousStore;

final class SommelierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sommelier.php', 'sommelier');

        $this->app->singleton(EngineManager::class);
        $this->app->bind(AnonymousStore::class, CacheAnonymousStore::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/sommelier.php' => $this->app->configPath('sommelier.php'),
        ], 'sommelier-config');

        $this->commands([
            HealthCommand::class,
            MakeScenarioCommand::class,
            ScenarioCommand::class,
            SyncItemsCommand::class,
            SyncUsersCommand::class,
        ]);
    }
}
