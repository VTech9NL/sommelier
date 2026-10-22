<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\GeneratorCommand;
use Override;

#[Signature('make:scenario {name : The name of the scenario class}')]
#[Description('Create a new recommendation scenario class')]
final class MakeScenarioCommand extends GeneratorCommand
{
    protected $type = 'Scenario';

    #[Override]
    protected function getStub(): string
    {
        return __DIR__.'/stubs/scenario.stub';
    }

    /**
     * @param  string  $rootNamespace
     */
    #[Override]
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Recommendations';
    }
}
