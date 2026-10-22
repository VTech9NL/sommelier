<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

final readonly class Score
{
    public function __construct(
        public string $id,
        public ?float $score,
    ) {}
}
