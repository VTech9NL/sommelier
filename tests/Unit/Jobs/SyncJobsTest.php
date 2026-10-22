<?php

declare(strict_types=1);

use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Queue;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Jobs\DeleteItem;
use Vtech9\Sommelier\Jobs\DeleteUser;
use Vtech9\Sommelier\Jobs\InsertFeedback;
use Vtech9\Sommelier\Jobs\UpdateUserLabels;
use Vtech9\Sommelier\Jobs\UpsertItem;
use Vtech9\Sommelier\Jobs\UpsertUser;
use Vtech9\Sommelier\Tests\Fixtures\Models\Article;
use Vtech9\Sommelier\Tests\Fixtures\Models\Reader;

it('sends the row as it is when the job runs', function (): void {
    config()->set('sommelier.auto_sync', false);
    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $job = new UpsertItem($article);
    $article->update(['topic' => 'sport']);
    $fake = Sommelier::fake();

    dispatch_sync($job);
    dispatch_sync($job);

    expect($fake->findItem((string) $article->id)?->categories)->toBe(['sport']);
});

it('declares the retry rules of a sync job', function (string $job): void {
    $reflection = new ReflectionClass($job);

    expect($reflection->getAttributes(Tries::class)[0]->getArguments())->toBe([3])
        ->and($reflection->getAttributes(Backoff::class)[0]->getArguments())->toBe([[10, 60, 300]])
        ->and($reflection->getAttributes(Timeout::class)[0]->getArguments())->toBe([60]);
})->with([UpsertItem::class, DeleteItem::class, UpsertUser::class, DeleteUser::class, InsertFeedback::class, UpdateUserLabels::class]);

it('fails the job when the engine fails, so the queue retries it', function (): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));

    dispatch_sync(new DeleteItem('i1'));
})->throws(EngineFailed::class);

it('puts each sync job on the queue of the config', function (): void {
    config()->set('sommelier.queue.name', 'recommendations');
    Queue::fake();

    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $reader = Reader::query()->create(['language' => 'hi']);
    $article->delete();
    $reader->delete();

    foreach ([UpsertItem::class, DeleteItem::class, UpsertUser::class, DeleteUser::class] as $job) {
        Queue::assertPushedOn('recommendations', $job);
    }
});
