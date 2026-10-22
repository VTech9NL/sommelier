<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

final readonly class HealthStatus
{
    public function __construct(
        public bool $ready,
        public ?string $message = null,
    ) {}
}
