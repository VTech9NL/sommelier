<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Enums;

enum ScenarioKind: string
{
    case Recommend = 'recommend';
    case ItemToItem = 'item-to-item';
    case Latest = 'latest';
    case NonPersonalized = 'non-personalized';
    case Collaborative = 'collaborative';
}
