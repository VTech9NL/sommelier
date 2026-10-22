<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Data;

use Vtech9\Sommelier\Enums\ScenarioKind;

final readonly class Query
{
    /**
     * @param  list<string>  $categories
     */
    public function __construct(
        public ScenarioKind $kind,
        public ?string $userId = null,
        public ?string $itemId = null,
        public array $categories = [],
        public ?string $recommender = null,
        public int $limit = 12,
        public int $offset = 0,
    ) {}
}
