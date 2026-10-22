<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Concerns\RecommendableUser;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Exceptions\EngineFailed;

#[Signature('sommelier:sync-users {model : The class of the model} {--chunk=500 : The rows in each request}')]
#[Description('Send each row of a recommendable user model to the engine as a user')]
final class SyncUsersCommand extends Command
{
    public function handle(EngineManager $manager): int
    {
        $model = $this->argument('model');
        assert(is_string($model));

        if (! class_exists($model) || ! is_subclass_of($model, Model::class) || ! in_array(RecommendableUser::class, class_uses_recursive($model), true)) {
            $this->components->error("The class [{$model}] does not use ".RecommendableUser::class.'.');

            return self::FAILURE;
        }

        $synced = 0;
        $failed = 0;

        $model::query()->chunkById(max(1, (int) $this->option('chunk')), function (Collection $rows) use ($manager, &$synced, &$failed): void {
            foreach ($rows as $row) {
                try {
                    $manager->engine()->upsertUser($this->item($row));
                    $synced++;
                } catch (EngineFailed $engineFailed) {
                    report($engineFailed);
                    $failed++;
                }
            }
        });

        $this->components->info("Synced {$synced} users.".($failed > 0 ? " {$failed} failed." : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function item(Model $row): User
    {
        assert(method_exists($row, 'toRecommendableUser'));
        $item = $row->toRecommendableUser();
        assert($item instanceof User);

        return $item;
    }
}
