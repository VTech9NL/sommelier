<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use Illuminate\Support\Manager;
use Override;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Engines\Gorse\GorseEngine;
use Vtech9\Sommelier\Engines\NullEngine;

/**
 * @mixin Engine
 */
final class EngineManager extends Manager
{
    public function engine(?string $name = null): Engine
    {
        $engine = $this->driver($name);
        assert($engine instanceof Engine);

        return $engine;
    }

    public function createGorseDriver(): GorseEngine
    {
        return $this->container->make(GorseEngine::class);
    }

    public function createNullDriver(): NullEngine
    {
        return new NullEngine;
    }

    #[Override]
    public function getDefaultDriver(): string
    {
        return $this->config->string('sommelier.driver');
    }
}
