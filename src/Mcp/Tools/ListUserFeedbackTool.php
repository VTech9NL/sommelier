<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Override;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Exceptions\EngineFailed;

#[Name('sommelier-list-user-feedback')]
#[Description('List the feedback that the recommendation engine keeps for a user, of one type or of each type.')]
#[IsReadOnly]
final class ListUserFeedbackTool extends Tool
{
    public function handle(Request $request, EngineManager $manager): Response
    {
        try {
            $feedback = $manager->engine()->userFeedback(
                $request->string('user')->toString(),
                $request->filled('type') ? $request->string('type')->toString() : null,
                min(100, max(1, $request->integer('limit', 50))),
            );
        } catch (EngineFailed $engineFailed) {
            return Response::error('The engine failed: '.$engineFailed->getMessage());
        }

        return Response::text(json_encode($feedback->map(fn (Feedback $entry): array => [
            'type' => $entry->type,
            'item_id' => $entry->itemId,
            'value' => $entry->value,
            'timestamp' => $entry->timestamp->toIso8601String(),
        ])->all(), JSON_THROW_ON_ERROR));
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'user' => $schema->string()->description('The user id.')->required(),
            'type' => $schema->string()->description('The feedback type, for example like.'),
            'limit' => $schema->integer()->description('The number of entries, 1 to 100. The default is 50.'),
        ];
    }
}
