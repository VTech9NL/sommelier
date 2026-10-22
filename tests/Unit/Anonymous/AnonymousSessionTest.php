<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Vtech9\Sommelier\Anonymous\AnonymousSession;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Jobs\InsertFeedback;
use Vtech9\Sommelier\Jobs\UpdateUserLabels;
use Vtech9\Sommelier\Tests\Fixtures\Facet;

it('recommends from the session feedback', function (): void {
    $feedback = [];
    Sommelier::fake()->recommendUsing(function (Query $query, array $sent) use (&$feedback): Collection {
        $feedback = $sent;

        return collect([new Score('i9', 0.5)]);
    });
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');
    $session->record('i2', 'like', 2.0);

    $scores = $session->recommend(5, 10, ['a']);

    expect($scores->all())->toEqual([new Score('i9', 0.5)])
        ->and($feedback)->toEqual([
            new Feedback('view', '', 'i1', 1.0, CarbonImmutable::now()->startOfSecond()),
            new Feedback('like', '', 'i2', 2.0, CarbonImmutable::now()->startOfSecond()),
        ]);
});

it('keeps only the newest feedback', function (): void {
    config()->set('sommelier.anonymous.max_feedback', 2);
    $feedback = [];
    Sommelier::fake()->recommendUsing(function (Query $query, array $sent) use (&$feedback): Collection {
        $feedback = $sent;

        return collect();
    });
    $session = Sommelier::anonymous('g1');

    $session->record('i1', 'view');
    $session->record('i2', 'view');
    $session->record('i3', 'like');
    $session->recommend(5, 0, []);

    expect(array_map(fn (Feedback $entry): string => $entry->itemId, $feedback))->toBe(['i2', 'i3']);
});

it('gives the fallback when the engine fails', function (): void {
    Exceptions::fake();
    Sommelier::fake()->failWith(new EngineFailed('down'));

    $scores = Sommelier::anonymous('g1')->recommend(2, 0, [], fn (): Collection => collect(['a', 'b', 'c']));

    expect($scores->all())->toEqual([new Score('a', null), new Score('b', null)]);
    Exceptions::assertReported(EngineFailed::class);
});

it('gives the fallback when the driver is null', function (): void {
    expect(Sommelier::anonymous('g1')->recommend(5, 0, [], fn (): Collection => collect(['a']))->pluck('id')->all())->toBe(['a'])
        ->and(Sommelier::anonymous('g1')->recommend(5, 0, []))->toBeEmpty();
});

it('claims the feedback for a user and empties the store', function (): void {
    Queue::fake();
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');
    $session->record('i2', 'like', 2.0);

    $session->claim('u1');

    Queue::assertPushed(InsertFeedback::class, 2);
    Queue::assertPushed(InsertFeedback::class, fn (InsertFeedback $job): bool => $job->feedback->type === 'like'
        && $job->feedback->userId === 'u1'
        && $job->feedback->itemId === 'i2'
        && $job->feedback->value === 2.0
        && $job->feedback->timestamp->equalTo(CarbonImmutable::now()->startOfSecond()));
    Queue::assertNotPushed(UpdateUserLabels::class);

    $session->claim('u1');

    Queue::assertPushed(InsertFeedback::class, 2);
});

it('claims the facets as labels of the user', function (): void {
    $fake = Sommelier::fake();
    $fake->upsertUser(new User('u1', ['language' => 'hi', 'country' => 'old'], 'note'));

    $session = Sommelier::anonymous('g1');

    $session->recordFacet(Facet::Country, 'in');
    $session->recordFacet(Facet::Country, 'np');
    $session->recordFacet(Facet::Country, 'np');
    $session->claim('u1');

    expect($fake->findUser('u1'))->toEqual(new User('u1', ['language' => 'hi', 'country' => ['np', 'in']], 'note'));
});

it('claims the facets for a user that the engine does not know', function (): void {
    $fake = Sommelier::fake();
    $session = Sommelier::anonymous('g1');

    $session->recordFacet(Facet::Language, 'hi');
    $session->claim('u2');

    expect($fake->findUser('u2'))->toEqual(new User('u2', ['language' => ['hi']]));
});

it('does not read the feedback of another guest', function (): void {
    $feedback = [];
    Sommelier::fake()->recommendUsing(function (Query $query, array $sent) use (&$feedback): Collection {
        $feedback = $sent;

        return collect();
    });
    Sommelier::anonymous('g1')->record('i1', 'view');

    Sommelier::anonymous('g2')->recommend(5, 0, []);

    expect($feedback)->toBe([]);
});

it('forgets the session', function (): void {
    $feedback = null;
    Sommelier::fake()->recommendUsing(function (Query $query, array $sent) use (&$feedback): Collection {
        $feedback = $sent;

        return collect();
    });
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');

    $session->forget();
    $session->recommend(5, 0, []);

    expect($feedback)->toBe([]);
});

it('expires the session', function (): void {
    $feedback = null;
    Sommelier::fake()->recommendUsing(function (Query $query, array $sent) use (&$feedback): Collection {
        $feedback = $sent;

        return collect();
    });
    Sommelier::anonymous('g1')->record('i1', 'view');

    $this->travel(config()->integer('sommelier.anonymous.ttl_minutes') + 1)->minutes();
    Sommelier::anonymous('g1')->recommend(5, 0, []);

    expect($feedback)->toBe([]);
});

it('may not open a session with an empty guest id', function (): void {
    Sommelier::anonymous(' ');
})->throws(InvalidArgumentException::class, 'The anonymous id may not be empty.');

it('changes the store of a guest only under the lock of the guest', function (Closure $change): void {
    Queue::fake();
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');

    $lock = Cache::lock('sommelier:anonymous-lock:g1', 10);
    $lock->get();
    Sleep::fake(syncWithCarbon: true);

    expect(fn () => $change($session))->toThrow(LockTimeoutException::class);

    $lock->release();
    Queue::assertNothingPushed();
    expect(Cache::get('sommelier:anonymous:g1')['feedback'])->toHaveCount(1)
        ->and(Cache::get('sommelier:anonymous:g1')['facets'])->toBe([]);
})->with([
    'record' => [fn (AnonymousSession $session) => $session->record('i2', 'view')],
    'record a facet' => [fn (AnonymousSession $session) => $session->recordFacet(Facet::Country, 'in')],
    'claim' => [fn (AnonymousSession $session) => $session->claim('u1')],
    'forget' => [fn (AnonymousSession $session) => $session->forget()],
]);

it('does not lock the store of another guest', function (): void {
    Cache::lock('sommelier:anonymous-lock:g1', 10)->get();
    Sleep::fake(syncWithCarbon: true);

    Sommelier::anonymous('g2')->record('i1', 'view');

    expect(Cache::get('sommelier:anonymous:g2')['feedback'])->toHaveCount(1);
});

it('dispatches the claim after it releases the lock of the guest', function (): void {
    Sommelier::fake();
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');
    $session->recordFacet(Facet::Country, 'in');

    $free = [];
    Event::listen(JobProcessing::class, function () use (&$free): void {
        $lock = Cache::lock('sommelier:anonymous-lock:g1', 10);
        $free[] = $lock->get();
        $lock->release();
    });

    $session->claim('u1');

    expect($free)->toBe([true, true])
        ->and(Cache::has('sommelier:anonymous:g1'))->toBeFalse();
});

it('keeps the feedback of a guest when the claim fails', function (): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');
    $session->record('i2', 'like');

    expect(fn () => $session->claim('u1'))->toThrow(EngineFailed::class, 'down');

    expect(array_column(Cache::get('sommelier:anonymous:g1')['feedback'], 'item'))->toBe(['i1', 'i2']);
});

it('merges the failed claim with the newer records of the guest', function (): void {
    config()->set('sommelier.anonymous.max_feedback', 2);
    Sommelier::fake()->failWith(new EngineFailed('down'));
    $session = Sommelier::anonymous('g1');
    $session->record('i1', 'view');
    $session->record('i2', 'view');
    $session->recordFacet(Facet::Country, 'in');
    Event::listen(JobProcessing::class, function () use ($session): void {
        $session->record('i3', 'view');
        $session->recordFacet(Facet::Country, 'in');
    });

    expect(fn () => $session->claim('u1'))->toThrow(EngineFailed::class);

    expect(array_column(Cache::get('sommelier:anonymous:g1')['feedback'], 'item'))->toBe(['i2', 'i3'])
        ->and(Cache::get('sommelier:anonymous:g1')['facets'])->toBe(['country' => ['in' => 2]]);
});
