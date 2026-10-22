<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Exceptions;

use RuntimeException;
use Throwable;

final class EngineFailed extends RuntimeException
{
    public static function withStatus(string $engine, string $method, string $path, int $status): self
    {
        return new self("{$engine} {$method} {$path} failed with status {$status}.", $status);
    }

    public static function toConnect(string $engine, string $method, string $path, Throwable $previous): self
    {
        return new self("{$engine} {$method} {$path} failed to connect.", previous: $previous);
    }
}
