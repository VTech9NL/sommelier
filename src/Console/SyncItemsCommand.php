<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Concerns\Recommendable;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Exceptions\EngineFailed;

#[Signature('sommelier:sync-items {model : The class of the model} {--chunk=500 : The rows in each request}')]
#[Description('Send each row of a recommendable model to the engine as an item')]
final class SyncItemsCommand extends Command
{
    public function handle(EngineManager $manager): int
    {
        $model = $this->argument('model');
        assert(is_string($model));

        if (! class_exists($model) || ! is_subclass_of($model, Model::class) || ! in_array(Recommendable::class, class_uses_recursive($model), true)) {
            $this->components->error("The class [{$model}] does not use ".Recommendable::class.'.');

            return self::FAILURE;
        }

        $synced = 0;
        $failed = 0;

        $model::query()->chunkById(max(1, (int) $this->option('chunk')), function (Collection $rows) use ($manager, &$synced, &$failed): void {
            try {
                $manager->engine()->upsertItems(array_values($rows->map(fn (Model $row): Item => $this->item($row))->all()));
                $synced += $rows->count();
            } catch (EngineFailed $engineFailed) {
                report($engineFailed);
                $failed += $rows->count();
            }
        });

        $this->components->info("Synced {$synced} items.".($failed > 0 ? " {$failed} failed." : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function item(Model $row): Item
    {
        assert(method_exists($row, 'toRecommendableItem'));
        $item = $row->toRecommendableItem();
        assert($item instanceof Item);

        return $item;
    }
}
