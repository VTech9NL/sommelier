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
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\EngineManager;

#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(60)]
#[DeleteWhenMissingModels]
final class UpsertUser implements ShouldQueue
{
    use Queueable;
    use QueuesOnConfig;

    public function __construct(public readonly Model $model)
    {
        $this->queueOnConfig();
    }

    public function handle(EngineManager $manager): void
    {
        assert(method_exists($this->model, 'toRecommendableUser'));
        $item = $this->model->toRecommendableUser();
        assert($item instanceof User);

        $manager->engine()->upsertUser($item);
    }
}
