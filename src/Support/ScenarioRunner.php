<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Support;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Scenario;

final readonly class ScenarioRunner
{
    /**
     * @return Collection<int, Score>
     *
     * @throws InvalidArgumentException when the class is not a scenario or the scenario misses its context
     */
    public function run(string $scenario, ?string $userId, ?string $itemId, ?int $limit): Collection
    {
        throw_unless(is_subclass_of($scenario, Scenario::class), InvalidArgumentException::class, "The class [{$scenario}] is not a scenario.");

        $pending = $scenario::make()->for($userId);

        if ($itemId !== null) {
            $pending->around($itemId);
        }

        if ($limit !== null) {
            $pending->take($limit);
        }

        return $pending->get();
    }
}
