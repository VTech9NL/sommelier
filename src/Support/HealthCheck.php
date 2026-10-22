<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Support;

use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Enums\BreakerState;
use Vtech9\Sommelier\Exceptions\EngineFailed;

final readonly class HealthCheck
{
    public function __construct(
        private EngineManager $manager,
        private CircuitBreaker $breaker,
    ) {}

    /**
     * @return array{driver: string, breaker: BreakerState, status: HealthStatus}
     */
    public function handle(): array
    {
        try {
            $status = $this->manager->engine()->health();
        } catch (EngineFailed $engineFailed) {
            $status = new HealthStatus(false, $engineFailed->getMessage());
        }

        return [
            'driver' => $this->manager->getDefaultDriver(),
            'breaker' => $this->breaker->state(),
            'status' => $status,
        ];
    }
}
