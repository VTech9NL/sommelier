<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use Illuminate\Support\Manager;
use InvalidArgumentException;
use Override;
use Vtech9\Sommelier\Anonymous\AnonymousSession;
use Vtech9\Sommelier\Contracts\AnonymousStore;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Engines\Gorse\GorseEngine;
use Vtech9\Sommelier\Engines\NullEngine;
use Vtech9\Sommelier\Support\EngineGuard;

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

    public function anonymous(string $anonymousId): AnonymousSession
    {
        throw_if(mb_trim($anonymousId) === '', InvalidArgumentException::class, 'The anonymous id may not be empty.');

        return new AnonymousSession(
            $anonymousId,
            $this->container->make(AnonymousStore::class),
            $this->container->make(EngineGuard::class),
            $this->config->integer('sommelier.anonymous.max_feedback'),
        );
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
