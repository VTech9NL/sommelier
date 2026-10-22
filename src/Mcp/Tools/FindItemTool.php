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
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Exceptions\EngineFailed;

#[Name('sommelier-find-item')]
#[Description('Give the item that the recommendation engine keeps for an id.')]
#[IsReadOnly]
final class FindItemTool extends Tool
{
    public function handle(Request $request, EngineManager $manager): Response
    {
        $id = $request->string('id')->toString();

        try {
            $item = $manager->engine()->findItem($id);
        } catch (EngineFailed $engineFailed) {
            return Response::error('The engine failed: '.$engineFailed->getMessage());
        }

        if (! $item instanceof Item) {
            return Response::text("The engine does not know [{$id}].");
        }

        return Response::text(json_encode([
            'id' => $item->id,
            'categories' => $item->categories,
            'labels' => $item->labels,
            'hidden' => $item->hidden,
            'timestamp' => $item->timestamp->toIso8601String(),
            'comment' => $item->comment,
        ], JSON_THROW_ON_ERROR));
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the item.')->required(),
        ];
    }
}
