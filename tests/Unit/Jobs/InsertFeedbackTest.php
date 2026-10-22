<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Jobs\InsertFeedback;

it('inserts the same feedback one time when the job runs two times', function (): void {
    $fake = Sommelier::fake();
    $job = new InsertFeedback(new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::now()));

    dispatch_sync($job);
    dispatch_sync($job);

    $fake->assertFeedbackInserted('like', 'u1', 'i1');
    expect($fake->userFeedback('u1', null, 10))->toHaveCount(1);
});

it('runs on the queue of the config', function (): void {
    config()->set('sommelier.queue.connection', 'redis');
    config()->set('sommelier.queue.name', 'recommendations');
    Queue::fake();

    dispatch(new InsertFeedback(new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::now())));

    Queue::assertPushedOn('recommendations', InsertFeedback::class, fn (InsertFeedback $job): bool => $job->connection === 'redis');
});

it('overwrites the feedback in gorse when the job runs two times', function (): void {
    config()->set('sommelier.driver', 'gorse');
    config()->set('sommelier.gorse.endpoint', 'http://gorse.test');
    Http::fake(['gorse.test/*' => Http::response(['RowAffected' => 1])]);
    $job = new InsertFeedback(new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::now()));

    dispatch_sync($job);
    dispatch_sync($job);

    $sent = Http::recorded()->map(fn (array $pair): array => [$pair[0]->method(), $pair[0]->url(), $pair[0]->data()[0]['Value']]);
    expect($sent->all())->toBe([
        ['PUT', 'http://gorse.test/api/feedback', 1.0],
        ['PUT', 'http://gorse.test/api/feedback', 1.0],
    ]);
});
