<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

final readonly class User
{
    /**
     * @param  array<string, string|list<string>>  $labels
     */
    public function __construct(
        public string $id,
        public array $labels = [],
        public ?string $comment = null,
    ) {}
}
