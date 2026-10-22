<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Concerns\Recommendable;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Tests\Fixtures\Models\Article;

it('syncs a new item', function (): void {
    $fake = Sommelier::fake();

    $article = Article::query()->create(['title' => 'One', 'topic' => 'news', 'published' => false]);

    expect($fake->findItem((string) $article->id))->toEqual(new Item(
        (string) $article->id,
        ['news'],
        ['topic' => 'news'],
        true,
        CarbonImmutable::now()->startOfSecond(),
    ));
});

it('syncs when a listed attribute changes', function (): void {
    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $fake = Sommelier::fake();

    $article->update(['topic' => 'sport']);

    $fake->assertItemUpserted((string) $article->id);
    expect($fake->findItem((string) $article->id)?->categories)->toBe(['sport']);
});

it('does not sync when no listed attribute changed', function (): void {
    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $fake = Sommelier::fake();

    $article->update(['views' => 10, 'title' => 'Two']);

    $fake->assertNothingSent();
});

it('deletes a deleted item', function (): void {
    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $fake = Sommelier::fake();

    $article->delete();

    $fake->assertItemDeleted((string) $article->id);
});

it('does not sync when auto sync is off', function (): void {
    config()->set('sommelier.auto_sync', false);
    $fake = Sommelier::fake();

    $article = Article::query()->create(['title' => 'One', 'topic' => 'news']);
    $article->update(['topic' => 'sport']);
    $article->delete();

    $fake->assertNothingSent();
});

it('gives a plain item by default', function (): void {
    $model = new #[WithoutTimestamps] class extends Model
    {
        use Recommendable;

        public function recommendableAttributes(): array
        {
            return [];
        }
    };

    $item = $model->forceFill(['id' => 7])->toRecommendableItem();

    expect($item)->toEqual(new Item('7', timestamp: CarbonImmutable::now()));
});
