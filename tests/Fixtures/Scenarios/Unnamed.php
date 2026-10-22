<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures\Scenarios;

use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Scenario;

final class Unnamed extends Scenario
{
    public function kind(): ScenarioKind
    {
        return ScenarioKind::NonPersonalized;
    }
}
