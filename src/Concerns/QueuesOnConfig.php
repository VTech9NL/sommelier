<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Concerns;

use Illuminate\Support\Facades\Config;

trait QueuesOnConfig
{
    private function queueOnConfig(): void
    {
        $connection = Config::get('sommelier.queue.connection');

        $this->onConnection(is_string($connection) ? $connection : null);
        $this->onQueue(Config::string('sommelier.queue.name'));
    }
}
