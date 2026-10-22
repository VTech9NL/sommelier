<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Exceptions;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\PendingScenario;
use Vtech9\Sommelier\Support\CircuitBreaker;
use Vtech9\Sommelier\Tests\Fixtures\Facet;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\ForYou;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Newest;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Popular;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Related;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Similar;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\Unnamed;

function contextItem(): Item
{
    return new Item('i1', labels: ['country' => 'in', 'language' => ['hi', 'en']]);
}

/**
 * @param  list<string>  $ids
 * @return Collection<int, Score>
 */
function scores(array $ids): Collection
{
    return collect($ids)->map(fn (string $id): Score => new Score($id, 1.0));
}

it('builds the query of the scenario', function (Closure $pending, Query $query): void {
    $fake = Sommelier::fake();
    $fake->upsertItems([contextItem()]);

    $pending()->get();

    $fake->assertRecommended($query);
})->with([
    'recommend' => [
        fn (): PendingScenario => ForYou::make()->for('u1')->where(Facet::Country, 'in')->take(5)->offset(10),
        new Query(ScenarioKind::Recommend, 'u1', null, ['in'], null, 5, 10),
    ],
    'item to item' => [
        fn (): PendingScenario => Related::make()->for('u1')->around(contextItem())->where(Facet::Language, ['hi', 'ta']),
        new Query(ScenarioKind::ItemToItem, 'u1', 'i1', ['in', 'hi', 'en', 'ta'], 'similar', 6),
    ],
    'item to item by id' => [
        fn (): PendingScenario => Related::make()->around('i1')->using([Facet::Language]),
        new Query(ScenarioKind::ItemToItem, null, 'i1', ['hi', 'en'], 'similar', 6),
    ],
    'item to item by an unknown id' => [
        fn (): PendingScenario => Related::make()->around('i404'),
        new Query(ScenarioKind::ItemToItem, null, 'i404', [], 'similar', 6),
    ],
    'latest' => [
        fn (): PendingScenario => Newest::make()->take(0)->offset(-3),
        new Query(ScenarioKind::Latest, limit: 1),
    ],
    'non personalized' => [
        fn (): PendingScenario => Popular::make()->for('u1'),
        new Query(ScenarioKind::NonPersonalized, 'u1', recommender: 'popular'),
    ],
    'collaborative' => [
        fn (): PendingScenario => Similar::make()->for('u1'),
        new Query(ScenarioKind::Collaborative, 'u1'),
    ],
]);

it('does not look up an item when no facet needs it', function (): void {
    $fake = Sommelier::fake();

    ForYou::make()->around('i1')->get();

    $fake->assertRecommended(new Query(ScenarioKind::Recommend, itemId: 'i1'));
    expect($fake->recommended())->toHaveCount(1);
});

it('may not run a scenario that misses its context', function (Closure $pending, string $message): void {
    Sommelier::fake();

    expect(fn (): Collection => $pending()->get())->toThrow(InvalidArgumentException::class, $message);
})->with([
    'item to item with no item' => [Related::make(...), 'The item-to-item scenario needs around().'],
    'collaborative with no user' => [Similar::make(...), 'The collaborative scenario needs for().'],
    'a recommender with no name' => [Unnamed::make(...), 'The non-personalized scenario needs recommender().'],
]);

it('removes the context item from the result', function (): void {
    Sommelier::fake()->recommendUsing(fn (): Collection => scores(['i1', 'i2']));

    expect(Related::make()->around(contextItem())->get()->all())->toEqual([new Score('i2', 1.0)]);
});

it('tries the looser facets when the result is empty', function (): void {
    $fake = Sommelier::fake()->recommendUsing(
        fn (Query $query): Collection => in_array('hi', $query->categories, true) ? scores(['i1']) : scores(['i9']),
    );

    $result = Related::make()->around(contextItem())->get();

    expect($result->pluck('id')->all())->toBe(['i9'])
        ->and($fake->recommended())->toHaveCount(2);
    $fake->assertRecommended(new Query(ScenarioKind::ItemToItem, null, 'i1', ['in'], 'similar', 6));
});

it('gives nothing when each facet list gives nothing', function (): void {
    $fake = Sommelier::fake();

    expect(Related::make()->around(contextItem())->get())->toBeEmpty()
        ->and($fake->recommended())->toHaveCount(3);
});

it('gives the fallback when the driver is null', function (): void {
    expect(ForYou::make()->fallback(fn (): Collection => collect(['a', 'b']))->get()->all())
        ->toEqual([new Score('a', null), new Score('b', null)]);
});

it('gives the fallback when the engine fails', function (): void {
    Exceptions::fake();
    Sommelier::fake()->failWith(new EngineFailed('down'));

    $result = Related::make()->around(contextItem())->fallback(fn (): Collection => collect(['i1', 'a']))->get();

    expect($result->all())->toEqual([new Score('a', null)]);
    Exceptions::assertReported(EngineFailed::class);
});

it('gives the fallback when the breaker is open and does not call the engine', function (): void {
    $fake = Sommelier::fake();
    $breaker = resolve(CircuitBreaker::class);

    foreach (range(1, config()->integer('sommelier.breaker.failures')) as $ignored) {
        $breaker->recordFailure();
    }

    expect(ForYou::make()->fallback(fn (): Collection => collect(['a']))->get()->pluck('id')->all())->toBe(['a']);
    $fake->assertNothingSent();
});

it('gives nothing when it has no fallback and the engine fails', function (): void {
    Exceptions::fake();
    Sommelier::fake()->failWith(new EngineFailed('down'));

    expect(ForYou::make()->get())->toBeEmpty();
});

it('cuts the fallback to the limit', function (): void {
    expect(ForYou::make()->take(2)->fallback(fn (): Collection => collect(['a', 'b', 'c']))->get()->pluck('id')->all())
        ->toBe(['a', 'b']);
});

it('reports a failure one time for each opening', function (): void {
    Exceptions::fake();
    Sommelier::fake()->failWith(new EngineFailed('down'));

    foreach (range(1, config()->integer('sommelier.breaker.failures') + 2) as $ignored) {
        ForYou::make()->get();
    }

    Exceptions::assertReportedCount(1);

    $this->travel(config()->integer('sommelier.breaker.cooldown'))->seconds();
    ForYou::make()->get();
    ForYou::make()->get();

    Exceptions::assertReportedCount(2);
});

it('closes the breaker after a success', function (): void {
    $fake = Sommelier::fake()->recommendUsing(fn (): Collection => scores(['a']));
    $breaker = resolve(CircuitBreaker::class);

    foreach (range(1, config()->integer('sommelier.breaker.failures') - 1) as $ignored) {
        $breaker->recordFailure();
    }

    ForYou::make()->get();
    $breaker->recordFailure();

    expect($breaker->allows())->toBeTrue()
        ->and($fake->recommended())->toHaveCount(1);
});
