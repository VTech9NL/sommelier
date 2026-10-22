<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Support;

use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Date;
use Vtech9\Sommelier\Enums\BreakerState;

final readonly class CircuitBreaker
{
    private const string OPEN_UNTIL = 'sommelier:breaker:open_until';

    private const string PROBE = 'sommelier:breaker:probe';

    private const string FAILURES = 'sommelier:breaker:failures';

    public function __construct(
        private Repository $cache,
        #[Config('sommelier.breaker.failures')] private int $failures,
        #[Config('sommelier.breaker.window')] private int $window,
        #[Config('sommelier.breaker.cooldown')] private int $cooldown,
    ) {}

    public function allows(): bool
    {
        $openUntil = $this->cache->get(self::OPEN_UNTIL);

        if (! is_int($openUntil)) {
            return true;
        }

        if (Date::now()->getTimestamp() < $openUntil) {
            return false;
        }

        return $this->cache->add(self::PROBE, true, $this->cooldown);
    }

    public function state(): BreakerState
    {
        $openUntil = $this->cache->get(self::OPEN_UNTIL);

        return match (true) {
            ! is_int($openUntil) => BreakerState::Closed,
            Date::now()->getTimestamp() < $openUntil => BreakerState::Open,
            default => BreakerState::HalfOpen,
        };
    }

    /**
     * Gives true for the first failure of each opening, the one to report.
     */
    public function recordFailure(): bool
    {
        if ($this->cache->has(self::OPEN_UNTIL)) {
            if ($this->cache->pull(self::PROBE) === null) {
                return false;
            }

            $this->open();

            return true;
        }

        $this->cache->add(self::FAILURES, 0, $this->window);
        $count = $this->cache->increment(self::FAILURES);

        if ($count >= $this->failures) {
            $this->open();
        }

        return $count === 1;
    }

    public function recordSuccess(): void
    {
        if (! $this->cache->has(self::FAILURES) && ! $this->cache->has(self::OPEN_UNTIL)) {
            return;
        }

        $this->cache->deleteMultiple([self::OPEN_UNTIL, self::PROBE, self::FAILURES]);
    }

    private function open(): void
    {
        $this->cache->forever(self::OPEN_UNTIL, Date::now()->getTimestamp() + $this->cooldown);
        $this->cache->deleteMultiple([self::PROBE, self::FAILURES]);
    }
}
