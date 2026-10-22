<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use Illuminate\Support\ServiceProvider;
use Vtech9\Sommelier\Console\MakeScenarioCommand;
use Vtech9\Sommelier\Console\SyncItemsCommand;
use Vtech9\Sommelier\Console\SyncUsersCommand;

final class SommelierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sommelier.php', 'sommelier');

        $this->app->singleton(EngineManager::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/sommelier.php' => $this->app->configPath('sommelier.php'),
        ], 'sommelier-config');

        $this->commands([
            MakeScenarioCommand::class,
            SyncItemsCommand::class,
            SyncUsersCommand::class,
        ]);
    }
}
