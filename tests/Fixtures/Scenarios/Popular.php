<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures\Scenarios;

use Vtech9\Sommelier\Contracts\NamedRecommender;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Scenario;
use Vtech9\Sommelier\Tests\Fixtures\Recommender;

final class Popular extends Scenario
{
    public function kind(): ScenarioKind
    {
        return ScenarioKind::NonPersonalized;
    }

    public function recommender(): NamedRecommender
    {
        return Recommender::Popular;
    }
}
