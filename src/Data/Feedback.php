<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

use Carbon\CarbonImmutable;

final readonly class Feedback
{
    public function __construct(
        public string $type,
        public string $userId,
        public string $itemId,
        public float $value,
        public CarbonImmutable $timestamp,
    ) {}
}
