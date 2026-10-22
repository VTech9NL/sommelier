<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Support;

use Closure;
use Illuminate\Support\Collection;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Engines\NullEngine;
use Vtech9\Sommelier\Exceptions\EngineFailed;

final readonly class EngineGuard
{
    public function __construct(
        private EngineManager $manager,
        private CircuitBreaker $breaker,
    ) {}

    /**
     * @param  (Closure(): Collection<int, string>)|null  $fallback
     * @return Collection<int, Score>
     */
    public static function fallbackScores(?Closure $fallback, int $limit, ?string $exclude = null): Collection
    {
        if (! $fallback instanceof Closure) {
            return collect();
        }

        return $fallback()
            ->reject(fn (string $id): bool => $id === $exclude)
            ->take($limit)
            ->map(fn (string $id): Score => new Score($id, null))
            ->values();
    }

    /**
     * Runs the call through the breaker. With the null driver, an open
     * breaker or a failure of the engine it gives the fallback instead.
     *
     * @param  Closure(Engine): Collection<int, Score>  $call
     * @param  Closure(): Collection<int, Score>  $fallback
     * @return Collection<int, Score>
     */
    public function recommend(Closure $call, Closure $fallback): Collection
    {
        $engine = $this->manager->engine();

        if ($engine instanceof NullEngine || ! $this->breaker->allows()) {
            return $fallback();
        }

        try {
            $scores = $call($engine);
        } catch (EngineFailed $engineFailed) {
            report_if($this->breaker->recordFailure(), $engineFailed);

            return $fallback();
        }

        $this->breaker->recordSuccess();

        return $scores;
    }
}
