<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Vtech9\Sommelier\Mcp\Tools\FindItemTool;
use Vtech9\Sommelier\Mcp\Tools\FindUserTool;
use Vtech9\Sommelier\Mcp\Tools\HealthTool;
use Vtech9\Sommelier\Mcp\Tools\ListUserFeedbackTool;
use Vtech9\Sommelier\Mcp\Tools\RunScenarioTool;

#[Name('Test Server')]
#[Version('1.0.0')]
final class TestServer extends Server
{
    protected array $tools = [
        HealthTool::class,
        RunScenarioTool::class,
        FindItemTool::class,
        FindUserTool::class,
        ListUserFeedbackTool::class,
    ];
}
