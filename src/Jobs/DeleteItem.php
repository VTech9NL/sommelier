<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Vtech9\Sommelier\Concerns\QueuesOnConfig;
use Vtech9\Sommelier\EngineManager;

#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(60)]
final class DeleteItem implements ShouldQueue
{
    use Queueable;
    use QueuesOnConfig;

    public function __construct(public readonly string $id)
    {
        $this->queueOnConfig();
    }

    public function handle(EngineManager $manager): void
    {
        $manager->engine()->deleteItem($this->id);
    }
}
