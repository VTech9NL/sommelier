<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Vtech9\Sommelier\Support\HealthCheck;

#[Name('sommelier-health')]
#[Description('Give the recommendation driver, the circuit breaker state and the health of the engine.')]
#[IsReadOnly]
final class HealthTool extends Tool
{
    public function handle(Request $request, HealthCheck $check): Response
    {
        $health = $check->handle();

        return Response::text(json_encode([
            'driver' => $health['driver'],
            'breaker' => $health['breaker']->value,
            'ready' => $health['status']->ready,
            'message' => $health['status']->message,
        ], JSON_THROW_ON_ERROR));
    }
}
