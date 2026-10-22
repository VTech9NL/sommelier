<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Support\CircuitBreaker;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\ForYou;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Related;

function openTheBreaker(): void
{
    foreach (range(1, config()->integer('sommelier.breaker.failures')) as $ignored) {
        resolve(CircuitBreaker::class)->recordFailure();
    }
}

it('prints the ids and scores of a scenario', function (): void {
    $fake = Sommelier::fake()->recommendUsing(fn (): Collection => collect([new Score('i1', 0.9), new Score('i2', null)]));

    $this->artisan('sommelier:scenario', ['scenario' => ForYou::class, '--user' => 'u1', '--item' => 'i0', '--limit' => 2])
        ->expectsTable(['Id', 'Score'], [['i1', '0.9'], ['i2', '-']])
        ->assertSuccessful();

    $fake->assertRecommended(new Query(ScenarioKind::Recommend, 'u1', 'i0', limit: 2));
});

it('says when a scenario gives nothing because the breaker is open', function (): void {
    $fake = Sommelier::fake();
    openTheBreaker();

    $this->artisan('sommelier:scenario', ['scenario' => ForYou::class])
        ->expectsOutputToContain('The breaker is open, so the scenario gives its fallback.')
        ->expectsOutputToContain('No recommendations.')
        ->assertSuccessful();

    $fake->assertNothingSent();
});

it('may not run a scenario that is not valid', function (array $arguments, string $message): void {
    Sommelier::fake();

    $this->artisan('sommelier:scenario', $arguments)
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'not a scenario' => [['scenario' => stdClass::class], 'The class [stdClass] is not a scenario.'],
    'no context item' => [['scenario' => Related::class], 'The item-to-item scenario needs around().'],
]);

it('prints the health of the engine', function (): void {
    Sommelier::fake();

    $this->artisan('sommelier:health')
        ->expectsTable(['Driver', 'Breaker', 'Ready', 'Message'], [[config('sommelier.driver'), 'closed', 'yes', '']])
        ->assertSuccessful();
});

it('fails the health check when the engine is not ready', function (): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));
    openTheBreaker();

    $this->artisan('sommelier:health')
        ->expectsTable(['Driver', 'Breaker', 'Ready', 'Message'], [[config('sommelier.driver'), 'open', 'no', 'down']])
        ->assertExitCode(1);
});
