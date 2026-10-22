<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Vtech9\Sommelier\SommelierServiceProvider;

it('turns the recommender off by default', function (): void {
    expect(config('sommelier.driver'))->toBe('null')
        ->and(config('sommelier.auto_sync'))->toBeTrue()
        ->and(config('sommelier.gorse.timeout'))->toBe(1.5);
});

it('publishes the config', function (): void {
    expect(ServiceProvider::pathsToPublish(SommelierServiceProvider::class, 'sommelier-config'))
        ->toHaveCount(1)
        ->and(array_first(ServiceProvider::pathsToPublish(SommelierServiceProvider::class, 'sommelier-config')))
        ->toBe(config_path('sommelier.php'));
});
