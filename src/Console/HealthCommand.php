<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Vtech9\Sommelier\Support\HealthCheck;

#[Signature('sommelier:health')]
#[Description('Print the driver, the breaker state and the health of the engine')]
final class HealthCommand extends Command
{
    public function handle(HealthCheck $check): int
    {
        $health = $check->handle();

        $this->table(['Driver', 'Breaker', 'Ready', 'Message'], [[
            $health['driver'],
            $health['breaker']->value,
            $health['status']->ready ? 'yes' : 'no',
            $health['status']->message ?? '',
        ]]);

        return $health['status']->ready ? self::SUCCESS : self::FAILURE;
    }
}
