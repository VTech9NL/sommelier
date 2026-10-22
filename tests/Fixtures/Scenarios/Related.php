<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures\Scenarios;

use Vtech9\Sommelier\Contracts\NamedRecommender;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Scenario;
use Vtech9\Sommelier\Tests\Fixtures\Facet;
use Vtech9\Sommelier\Tests\Fixtures\Recommender;

final class Related extends Scenario
{
    public function kind(): ScenarioKind
    {
        return ScenarioKind::ItemToItem;
    }

    public function facets(): array
    {
        return [Facet::Country, Facet::Language];
    }

    public function fallbacks(): array
    {
        return [[Facet::Country], []];
    }

    public function recommender(): NamedRecommender
    {
        return Recommender::Similar;
    }

    public function limit(): int
    {
        return 6;
    }
}
