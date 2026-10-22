<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Override;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Support\ScenarioRunner;

#[Name('sommelier-run-scenario')]
#[Description('Run a recommendation scenario and give the item ids and scores. A scenario gives its fallback when the engine fails.')]
#[IsReadOnly]
final class RunScenarioTool extends Tool
{
    public function handle(Request $request, ScenarioRunner $runner): Response
    {
        try {
            $scores = $runner->run(
                $request->string('scenario')->toString(),
                $request->filled('user') ? $request->string('user')->toString() : null,
                $request->filled('item') ? $request->string('item')->toString() : null,
                $request->filled('limit') ? $request->integer('limit') : null,
            );
        } catch (InvalidArgumentException $invalidArgumentException) {
            return Response::error($invalidArgumentException->getMessage());
        }

        return Response::text(json_encode($scores->map(fn (Score $score): array => ['id' => $score->id, 'score' => $score->score])->all(), JSON_THROW_ON_ERROR));
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'scenario' => $schema->string()->description('The class of the scenario.')->required(),
            'user' => $schema->string()->description('The user id.'),
            'item' => $schema->string()->description('The id of the context item.'),
            'limit' => $schema->integer()->description('The number of results.'),
        ];
    }
}
