<?php

declare(strict_types=1);

use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Engines\NullEngine;

it('selects the engine from config', function (string $driver, string $engine): void {
    config()->set('sommelier.driver', $driver);

    expect(resolve(EngineManager::class)->engine())->toBeInstanceOf($engine);
})->with([
    'null' => ['null', NullEngine::class],
]);

it('fails for an unknown driver', function (): void {
    config()->set('sommelier.driver', 'unknown');

    resolve(EngineManager::class)->engine();
})->throws(InvalidArgumentException::class, 'Driver [unknown] not supported.');
