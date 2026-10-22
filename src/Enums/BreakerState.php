<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Enums;

enum BreakerState: string
{
    case Closed = 'closed';
    case Open = 'open';
    case HalfOpen = 'half-open';
}
