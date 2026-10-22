<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Tests\Fixtures\Models\Article;
use Vtech9\Sommelier\Tests\Fixtures\Models\Reader;

beforeEach(function (): void {
    config()->set('sommelier.auto_sync', false);
    config()->set('sommelier.driver', 'gorse');
    config()->set('sommelier.gorse.endpoint', 'http://gorse.test');
});

it('syncs each item in chunks', function (): void {
    Http::fake(['gorse.test/*' => Http::response(['RowAffected' => 2])]);
    foreach (['a', 'b', 'c'] as $topic) {
        Article::query()->create(['title' => $topic, 'topic' => $topic]);
    }

    $this->artisan('sommelier:sync-items', ['model' => Article::class, '--chunk' => 2])
        ->expectsOutputToContain('Synced 3 items.')
        ->assertSuccessful();

    $batches = Http::recorded(fn (Request $request): bool => $request->url() === 'http://gorse.test/api/items')
        ->map(fn (array $pair): array => array_column($pair[0]->data(), 'ItemId'))
        ->all();
    expect($batches)->toBe([['1', '2'], ['3']]);
});

it('syncs each user in chunks', function (): void {
    Http::fake(['gorse.test/*' => Http::response(['RowAffected' => 1])]);
    foreach (['hi', 'en', 'ta'] as $language) {
        Reader::query()->create(['language' => $language]);
    }

    $this->artisan('sommelier:sync-users', ['model' => Reader::class, '--chunk' => 2])
        ->expectsOutputToContain('Synced 3 users.')
        ->assertSuccessful();

    Http::assertSentCount(3);
});

it('reports a failed chunk and continues', function (string $command, string $model, string $output): void {
    Exceptions::fake();
    Http::fakeSequence('gorse.test/*')->push([], 500)->whenEmpty(Http::response(['RowAffected' => 1]));
    foreach (['a', 'b', 'c'] as $value) {
        $model::query()->create($model === Article::class ? ['title' => $value, 'topic' => $value] : ['language' => $value]);
    }

    $this->artisan($command, ['model' => $model, '--chunk' => 2])
        ->expectsOutputToContain($output)
        ->assertFailed();

    Exceptions::assertReported(EngineFailed::class);
})->with([
    'items' => ['sommelier:sync-items', Article::class, 'Synced 1 items. 2 failed.'],
    'users' => ['sommelier:sync-users', Reader::class, 'Synced 2 users. 1 failed.'],
]);

it('may not sync a class that is not recommendable', function (string $command, string $model): void {
    $this->artisan($command, ['model' => $model])
        ->expectsOutputToContain("The class [{$model}] does not use")
        ->assertFailed();
})->with([
    'items of a user model' => ['sommelier:sync-items', Reader::class],
    'users of an item model' => ['sommelier:sync-users', Article::class],
    'items of an unknown class' => ['sommelier:sync-items', 'App\Missing'],
]);
