<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Enums\BreakerState;
use Vtech9\Sommelier\Support\CircuitBreaker;
use Vtech9\Sommelier\Support\ScenarioRunner;

#[Signature('sommelier:scenario {scenario : The class of the scenario} {--user= : The user id} {--item= : The id of the context item} {--limit= : The number of results}')]
#[Description('Run a scenario and print the ids and the scores')]
final class ScenarioCommand extends Command
{
    public function handle(ScenarioRunner $runner, CircuitBreaker $breaker): int
    {
        if ($breaker->state() === BreakerState::Open) {
            $this->components->warn('The breaker is open, so the scenario gives its fallback.');
        }

        try {
            $scores = $runner->run(
                (string) $this->text($this->argument('scenario')),
                $this->text($this->option('user')),
                $this->text($this->option('item')),
                $this->text($this->option('limit')) === null ? null : (int) $this->text($this->option('limit')),
            );
        } catch (InvalidArgumentException $invalidArgumentException) {
            $this->components->error($invalidArgumentException->getMessage());

            return self::FAILURE;
        }

        if ($scores->isEmpty()) {
            $this->components->info('No recommendations.');

            return self::SUCCESS;
        }

        $this->table(['Id', 'Score'], $scores->map(fn (Score $score): array => [$score->id, $score->score === null ? '-' : (string) $score->score])->all());

        return self::SUCCESS;
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }
}
