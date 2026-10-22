<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Facades;

use Illuminate\Support\Facades\Facade;
use Override;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Testing\FakeEngine;

/**
 * @mixin EngineManager
 * @mixin Engine
 */
final class Sommelier extends Facade
{
    public static function fake(): FakeEngine
    {
        $fake = new FakeEngine;
        $manager = resolve(EngineManager::class);

        $manager->forgetDrivers();
        $manager->extend($manager->getDefaultDriver(), fn (): FakeEngine => $fake);

        return $fake;
    }

    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return EngineManager::class;
    }
}
