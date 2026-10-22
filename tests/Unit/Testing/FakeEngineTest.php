<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PHPUnit\Framework\ExpectationFailedException;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Testing\FakeEngine;

it('swaps the engine of the manager', function (): void {
    $fake = Sommelier::fake();

    expect(resolve(EngineManager::class)->engine())->toBe($fake);
});

it('keeps each upsert, delete and feedback', function (): void {
    $fake = Sommelier::fake();
    $item = new Item('i1', ['c1'], ['tag' => 'a'], timestamp: CarbonImmutable::now());
    $user = new User('u1', ['tag' => ['a', 'b']]);

    Sommelier::upsertItems([$item]);
    Sommelier::upsertUser($user);
    Sommelier::insertFeedback([
        new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::now()),
        new Feedback('view', 'u1', 'i1', 1.0, CarbonImmutable::now()),
    ]);

    expect($fake->findItem('i1'))->toBe($item)
        ->and($fake->findUser('u1'))->toBe($user)
        ->and($fake->userFeedback('u1', 'like', 10)->pluck('type')->all())->toBe(['like'])
        ->and($fake->userFeedback('u1', null, 1))->toHaveCount(1)
        ->and($fake->userFeedback('u2', null, 10))->toBeEmpty()
        ->and($fake->health()->ready)->toBeTrue();

    Sommelier::deleteItem('i1');
    Sommelier::deleteUser('u1');

    expect($fake->findItem('i1'))->toBeNull()
        ->and($fake->findUser('u1'))->toBeNull();
});

it('passes an assertion after the matching call', function (Closure $call, Closure $assertion): void {
    $fake = Sommelier::fake();

    $call($fake);

    $assertion($fake);
})->with('fake assertions');

it('fails an assertion with no call', function (Closure $call, Closure $assertion): void {
    $fake = Sommelier::fake();

    expect(fn () => $assertion($fake))->toThrow(ExpectationFailedException::class);
})->with('fake assertions');

it('passes an assertion that nothing was sent only with no call', function (): void {
    $fake = Sommelier::fake();

    $fake->assertNothingSent();
    $fake->deleteUser('u1');

    expect(fn () => $fake->assertNothingSent())->toThrow(ExpectationFailedException::class);
});

it('fails an assertion that an item was not upserted after the upsert', function (): void {
    $fake = Sommelier::fake();

    $fake->assertItemNotUpserted('i1');
    $fake->upsertItems([new Item('i1', timestamp: CarbonImmutable::now())]);

    expect(fn () => $fake->assertItemNotUpserted('i1'))->toThrow(ExpectationFailedException::class);
});

it('recommends with the given closure', function (): void {
    $fake = Sommelier::fake()->recommendUsing(
        fn (Query $query, array $feedback): Collection => collect([new Score($query->kind->value, count($feedback))]),
    );
    $query = new Query(ScenarioKind::Latest);

    expect($fake->recommend($query)->all())->toEqual([new Score('latest', 0.0)])
        ->and($fake->recommendForSession($query, [new Feedback('like', 'g', 'i1', 1.0, CarbonImmutable::now())])->all())
        ->toEqual([new Score('latest', 1.0)]);
});

it('gives no recommendations by default', function (): void {
    expect(Sommelier::fake()->recommend(new Query(ScenarioKind::Latest)))->toBeEmpty();
});

it('fails each call with the given failure', function (Closure $call): void {
    $fake = Sommelier::fake()->failWith(new EngineFailed('down'));

    expect(fn () => $call($fake))->toThrow(EngineFailed::class, 'down');
})->with([
    'recommend' => [fn (FakeEngine $fake): Collection => $fake->recommend(new Query(ScenarioKind::Latest))],
    'session' => [fn (FakeEngine $fake): Collection => $fake->recommendForSession(new Query(ScenarioKind::Recommend), [])],
    'upsert items' => [fn (FakeEngine $fake) => $fake->upsertItems([])],
    'delete item' => [fn (FakeEngine $fake) => $fake->deleteItem('i1')],
    'upsert user' => [fn (FakeEngine $fake) => $fake->upsertUser(new User('u1'))],
    'delete user' => [fn (FakeEngine $fake) => $fake->deleteUser('u1')],
    'feedback' => [fn (FakeEngine $fake) => $fake->insertFeedback([])],
    'find item' => [fn (FakeEngine $fake): ?Item => $fake->findItem('i1')],
    'find user' => [fn (FakeEngine $fake): ?User => $fake->findUser('u1')],
    'user feedback' => [fn (FakeEngine $fake): Collection => $fake->userFeedback('u1', null, 1)],
    'health' => [fn (FakeEngine $fake): HealthStatus => $fake->health()],
]);

dataset('fake assertions', [
    'item upserted' => [
        fn (FakeEngine $fake) => $fake->upsertItems([new Item('i1', timestamp: CarbonImmutable::now())]),
        fn (FakeEngine $fake) => $fake->assertItemUpserted('i1'),
    ],
    'user upserted' => [
        fn (FakeEngine $fake) => $fake->upsertUser(new User('u1')),
        fn (FakeEngine $fake) => $fake->assertUserUpserted('u1'),
    ],
    'item deleted' => [
        fn (FakeEngine $fake) => $fake->deleteItem('i1'),
        fn (FakeEngine $fake) => $fake->assertItemDeleted('i1'),
    ],
    'user deleted' => [
        fn (FakeEngine $fake) => $fake->deleteUser('u1'),
        fn (FakeEngine $fake) => $fake->assertUserDeleted('u1'),
    ],
    'feedback inserted' => [
        fn (FakeEngine $fake) => $fake->insertFeedback([new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::now())]),
        fn (FakeEngine $fake) => $fake->assertFeedbackInserted('like', 'u1', 'i1'),
    ],
]);
