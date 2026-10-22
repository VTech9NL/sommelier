<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures;

use Vtech9\Sommelier\Contracts\NamedRecommender;

enum Recommender: string implements NamedRecommender
{
    case Similar = 'similar';
    case Popular = 'popular';

    public function recommenderName(): string
    {
        return $this->value;
    }
}
