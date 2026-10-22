<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Contracts;

interface NamedRecommender
{
    public function recommenderName(): string;
}
