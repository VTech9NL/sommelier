<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use BackedEnum;
use Vtech9\Sommelier\Contracts\NamedRecommender;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Support\CircuitBreaker;

abstract class Scenario
{
    abstract public function kind(): ScenarioKind;

    public static function make(): PendingScenario
    {
        $scenario = resolve(static::class);
        assert($scenario instanceof self);

        return new PendingScenario(
            $scenario,
            resolve(EngineManager::class),
            resolve(CircuitBreaker::class),
        );
    }

    /**
     * @return list<BackedEnum>
     */
    public function facets(): array
    {
        return [];
    }

    /**
     * @return list<list<BackedEnum>>
     */
    public function fallbacks(): array
    {
        return [];
    }

    public function recommender(): ?NamedRecommender
    {
        return null;
    }

    public function limit(): int
    {
        return 12;
    }
}
