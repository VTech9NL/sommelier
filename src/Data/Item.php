<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

use Carbon\CarbonImmutable;

final readonly class Item
{
    /**
     * @param  list<string>  $categories
     * @param  array<string, string|list<string>>  $labels
     */
    public function __construct(
        public string $id,
        public array $categories = [],
        public array $labels = [],
        public bool $hidden = false,
        public CarbonImmutable $timestamp = new CarbonImmutable,
        public ?string $comment = null,
    ) {}
}
