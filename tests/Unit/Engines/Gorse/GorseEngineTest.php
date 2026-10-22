<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\EngineManager;
use Vtech9\Sommelier\Engines\Gorse\GorseEngine;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\ForYou;

beforeEach(function (): void {
    config()->set('sommelier.driver', 'gorse');
    config()->set('sommelier.gorse.endpoint', 'http://gorse.test');
});

function gorse(): GorseEngine
{
    $engine = resolve(EngineManager::class)->engine();
    assert($engine instanceof GorseEngine);

    return $engine;
}

function scoreRows(): array
{
    return [['Id' => 'i1', 'Score' => 0.9], ['Id' => 'i2', 'Score' => 0.5]];
}

it('recommends for each scenario kind', function (Query $query, string $method, string $url): void {
    Http::fake(['gorse.test/*' => Http::response(scoreRows())]);

    $scores = gorse()->recommend($query);

    expect($scores->all())->toEqual([new Score('i1', 0.9), new Score('i2', 0.5)]);
    Http::assertSent(fn (Request $request): bool => $request->method() === $method && $request->url() === $url);
})->with([
    'recommend' => [
        new Query(ScenarioKind::Recommend, 'u 1', categories: ['a', 'b'], limit: 5, offset: 10),
        'GET',
        'http://gorse.test/api/recommend/u%201?category=a&category=b&n=5&offset=10',
    ],
    'recommend for a guest' => [
        new Query(ScenarioKind::Recommend, categories: ['a'], limit: 5),
        'POST',
        'http://gorse.test/api/session/recommend?category=a&n=5&offset=0',
    ],
    'item to item' => [
        new Query(ScenarioKind::ItemToItem, 'u1', 'i 9', ['a', 'b'], 'similar', 6),
        'GET',
        'http://gorse.test/api/item-to-item/similar/i%209?category=a&category=b&n=6&offset=0&user-id=u1',
    ],
    'latest' => [
        new Query(ScenarioKind::Latest, 'u1', categories: ['a', 'b']),
        'GET',
        'http://gorse.test/api/latest?category=a&n=12&offset=0&user-id=u1',
    ],
    'non personalized' => [
        new Query(ScenarioKind::NonPersonalized, recommender: 'popular'),
        'GET',
        'http://gorse.test/api/non-personalized/popular?n=12&offset=0',
    ],
    'collaborative' => [
        new Query(ScenarioKind::Collaborative, 'u1', categories: ['a']),
        'GET',
        'http://gorse.test/api/collaborative-filtering/u1?category=a&n=12&offset=0',
    ],
]);

it('asks for scores from the personal recommender', function (): void {
    Http::fake(['gorse.test/*' => Http::response(scoreRows())]);

    gorse()->recommend(new Query(ScenarioKind::Recommend, 'u1'));

    Http::assertSent(fn (Request $request): bool => $request->header('X-API-Version') === ['2']);
});

it('recommends from the feedback of a session', function (): void {
    Http::fake(['gorse.test/*' => Http::response([['Id' => 'i3', 'Score' => null]])]);

    $scores = gorse()->recommendForSession(
        new Query(ScenarioKind::Recommend, limit: 3),
        [new Feedback('like', 'guest', 'i1', 1.0, CarbonImmutable::parse('2026-10-22 10:00:00'))],
    );

    expect($scores->all())->toEqual([new Score('i3', null)]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gorse.test/api/session/recommend?n=3&offset=0'
        && $request->data() === [[
            'FeedbackType' => 'like',
            'UserId' => 'guest',
            'ItemId' => 'i1',
            'Value' => 1.0,
            'Timestamp' => '2026-10-22T10:00:00Z',
            'Comment' => '',
        ]]);
});

it('writes to gorse', function (Closure $call, string $method, string $url, ?array $body): void {
    Http::fake(['gorse.test/*' => Http::response(['RowAffected' => 1])]);

    $call(gorse());

    Http::assertSent(fn (Request $request): bool => $request->method() === $method
        && $request->url() === $url
        && ($body === null || $request->data() === $body));
})->with([
    'upsert items' => [
        fn (GorseEngine $engine) => $engine->upsertItems([
            new Item('i1', ['c1'], ['tag' => ['a', 'b'], 'kind' => 'x'], true, CarbonImmutable::parse('2026-10-22 10:00:00', 'Asia/Kolkata'), 'note'),
            new Item('i2', timestamp: CarbonImmutable::parse('2026-10-22 10:00:00')),
        ]),
        'POST',
        'http://gorse.test/api/items',
        [
            ['ItemId' => 'i1', 'IsHidden' => true, 'Categories' => ['c1'], 'Timestamp' => '2026-10-22T04:30:00Z', 'Labels' => ['tag' => ['a', 'b'], 'kind' => 'x'], 'Comment' => 'note'],
            ['ItemId' => 'i2', 'IsHidden' => false, 'Categories' => [], 'Timestamp' => '2026-10-22T10:00:00Z', 'Labels' => [], 'Comment' => ''],
        ],
    ],
    'delete item' => [fn (GorseEngine $engine) => $engine->deleteItem('i/1'), 'DELETE', 'http://gorse.test/api/item/i%2F1', null],
    'upsert user' => [
        fn (GorseEngine $engine) => $engine->upsertUser(new User('u1', ['lang' => 'hi'], 'note')),
        'POST',
        'http://gorse.test/api/user',
        ['UserId' => 'u1', 'Labels' => ['lang' => 'hi'], 'Comment' => 'note'],
    ],
    'delete user' => [fn (GorseEngine $engine) => $engine->deleteUser('u1'), 'DELETE', 'http://gorse.test/api/user/u1', null],
    'insert feedback' => [
        fn (GorseEngine $engine) => $engine->insertFeedback([new Feedback('like', 'u1', 'i1', 2.0, CarbonImmutable::parse('2026-10-22 10:00:00'))]),
        'POST',
        'http://gorse.test/api/feedback',
        [['FeedbackType' => 'like', 'UserId' => 'u1', 'ItemId' => 'i1', 'Value' => 2.0, 'Timestamp' => '2026-10-22T10:00:00Z', 'Comment' => '']],
    ],
]);

it('sends nothing for an empty list', function (): void {
    Http::fake();

    gorse()->upsertItems([]);
    gorse()->insertFeedback([]);

    Http::assertNothingSent();
});

it('finds an item', function (): void {
    Http::fake(['gorse.test/api/item/i1' => Http::response([
        'ItemId' => 'i1',
        'IsHidden' => true,
        'Categories' => ['c1'],
        'Timestamp' => '2026-10-22T10:00:00Z',
        'Labels' => ['tag' => ['a', 'b'], 'kind' => 'x', 'flag' => true, 'score' => 3, 'mixed' => ['a', 1]],
        'Comment' => 'note',
    ])]);

    expect(gorse()->findItem('i1'))->toEqual(new Item(
        'i1',
        ['c1'],
        ['tag' => ['a', 'b'], 'kind' => 'x', 'mixed' => ['a']],
        true,
        CarbonImmutable::parse('2026-10-22T10:00:00Z'),
        'note',
    ));
});

it('finds a user', function (): void {
    Http::fake(['gorse.test/api/user/u1' => Http::response(['UserId' => 'u1', 'Labels' => ['lang' => 'hi'], 'Comment' => ''])]);

    expect(gorse()->findUser('u1'))->toEqual(new User('u1', ['lang' => 'hi']));
});

it('gives no item or user that gorse does not know', function (): void {
    Http::fake(['gorse.test/*' => Http::response(['Error' => 'not found'], 404)]);

    expect(gorse()->findItem('i404'))->toBeNull()
        ->and(gorse()->findUser('u404'))->toBeNull();
});

it('fails to find when gorse fails', function (): void {
    Http::fake(['gorse.test/*' => Http::response([], 500)]);

    gorse()->findItem('i1');
})->throws(EngineFailed::class);

it('lists the feedback of a user', function (?string $type, string $url): void {
    Http::fake(['gorse.test/*' => Http::response([
        ['FeedbackType' => 'like', 'UserId' => 'u1', 'ItemId' => 'i1', 'Value' => 1, 'Timestamp' => '2026-10-22T10:00:00Z'],
        ['FeedbackType' => 'like', 'UserId' => 'u1', 'ItemId' => 'i2', 'Value' => 1, 'Timestamp' => '2026-10-22T11:00:00Z'],
    ])]);

    $feedback = gorse()->userFeedback('u1', $type, 1);

    expect($feedback->all())->toEqual([new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::parse('2026-10-22T10:00:00Z'))]);
    Http::assertSent(fn (Request $request): bool => $request->url() === $url);
})->with([
    'each type' => [null, 'http://gorse.test/api/user/u1/feedback'],
    'one type' => ['like', 'http://gorse.test/api/user/u1/feedback/like'],
]);

it('gives the health of gorse', function (Closure $response, HealthStatus $status): void {
    Http::fake(['gorse.test/api/health/ready' => $response()]);

    expect(gorse()->health())->toEqual($status);
})->with([
    'ready' => [fn () => Http::response(['Ready' => true]), new HealthStatus(true)],
    'not ready' => [fn () => Http::response(['Ready' => false], 503), new HealthStatus(false, 'Gorse GET /api/health/ready failed with status 503.')],
    'down' => [fn () => Http::failedConnection(), new HealthStatus(false, 'Gorse GET /api/health/ready failed to connect.')],
]);

it('reads no score from a body that is not a list', function (): void {
    Http::fake(['gorse.test/*' => Http::response('nothing')]);

    expect(gorse()->recommend(new Query(ScenarioKind::Latest)))->toBeEmpty();
});

it('gives the fallback when the engine times out', function (): void {
    Exceptions::fake();
    Http::fake(['gorse.test/*' => Http::failedConnection()]);

    $result = ForYou::make()->for('u1')->fallback(fn (): Collection => collect(['a']))->get();

    expect($result->all())->toEqual([new Score('a', null)]);
    Exceptions::assertReported(EngineFailed::class);
});
