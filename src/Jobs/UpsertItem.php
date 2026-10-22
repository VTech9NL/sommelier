<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Vtech9\Sommelier\Concerns\QueuesOnConfig;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\EngineManager;

#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(60)]
#[DeleteWhenMissingModels]
final class UpsertItem implements ShouldQueue
{
    use Queueable;
    use QueuesOnConfig;

    public function __construct(public readonly Model $model)
    {
        $this->queueOnConfig();
    }

    public function handle(EngineManager $manager): void
    {
        assert(method_exists($this->model, 'toRecommendableItem'));
        $item = $this->model->toRecommendableItem();
        assert($item instanceof Item);

        $manager->engine()->upsertItems([$item]);
    }
}
