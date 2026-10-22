<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Mcp;

use Laravel\Mcp\Server\Tool;
use Vtech9\Sommelier\Mcp\Tools\FindItemTool;
use Vtech9\Sommelier\Mcp\Tools\FindUserTool;
use Vtech9\Sommelier\Mcp\Tools\HealthTool;
use Vtech9\Sommelier\Mcp\Tools\ListUserFeedbackTool;
use Vtech9\Sommelier\Mcp\Tools\RunScenarioTool;

final class SommelierTools
{
    /**
     * @return list<class-string<Tool>>
     */
    public static function all(): array
    {
        return [
            HealthTool::class,
            RunScenarioTool::class,
            FindItemTool::class,
            FindUserTool::class,
            ListUserFeedbackTool::class,
        ];
    }
}
