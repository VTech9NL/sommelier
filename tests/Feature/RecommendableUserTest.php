<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Queue;
use Vtech9\Sommelier\Concerns\RecommendableUser;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Jobs\InsertFeedback;
use Vtech9\Sommelier\Tests\Fixtures\Models\Reader;

it('syncs a new user', function (): void {
    $fake = Sommelier::fake();

    $reader = Reader::query()->create(['language' => 'hi']);

    expect($fake->findUser((string) $reader->id))->toEqual(new User((string) $reader->id, ['language' => 'hi']));
});

it('syncs a user when a listed attribute changes', function (): void {
    $reader = Reader::query()->create(['language' => 'hi']);
    $fake = Sommelier::fake();

    $reader->update(['language' => 'en']);

    $fake->assertUserUpserted((string) $reader->id);
});

it('does not sync a user when no listed attribute changed', function (): void {
    $reader = Reader::query()->create(['language' => 'hi']);
    $fake = Sommelier::fake();

    $reader->update(['seen_at' => now()]);

    $fake->assertNothingSent();
});

it('deletes a deleted user', function (): void {
    $reader = Reader::query()->create(['language' => 'hi']);
    $fake = Sommelier::fake();

    $reader->delete();

    $fake->assertUserDeleted((string) $reader->id);
});

it('does not sync a user when auto sync is off', function (): void {
    config()->set('sommelier.auto_sync', false);
    $fake = Sommelier::fake();

    $reader = Reader::query()->create(['language' => 'hi']);
    $reader->update(['language' => 'en']);
    $reader->delete();

    $fake->assertNothingSent();
});

it('records feedback through the queue', function (): void {
    config()->set('sommelier.queue.connection', 'redis');
    config()->set('sommelier.queue.name', 'recommendations');

    $reader = Reader::query()->create(['language' => 'hi']);
    Queue::fake();

    $reader->recordFeedback('i1', 'like', 2.0);

    Queue::assertPushedOn('recommendations', InsertFeedback::class, fn (InsertFeedback $job): bool => $job->connection === 'redis'
        && $job->feedback->type === 'like'
        && $job->feedback->userId === (string) $reader->id
        && $job->feedback->itemId === 'i1'
        && $job->feedback->value === 2.0
        && $job->feedback->timestamp->equalTo(now()));
});

it('gives a user with no labels by default', function (): void {
    $model = new class extends Model
    {
        use RecommendableUser;

        public function recommendableAttributes(): array
        {
            return [];
        }
    };

    expect($model->forceFill(['id' => 7])->toRecommendableUser())->toEqual(new User('7'));
});
