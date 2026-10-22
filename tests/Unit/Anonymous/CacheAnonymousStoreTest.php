<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Vtech9\Sommelier\Anonymous\CacheAnonymousStore;

it('keeps each document under the key of its guest', function (): void {
    $store = resolve(CacheAnonymousStore::class);

    $store->update('g1', fn (array $document): array => ['feedback' => [], 'facets' => ['country' => ['in' => 1]]]);

    expect(Cache::get('sommelier:anonymous:g1'))->toBe(['feedback' => [], 'facets' => ['country' => ['in' => 1]]])
        ->and($store->get('g1'))->toBe(['feedback' => [], 'facets' => ['country' => ['in' => 1]]])
        ->and($store->get('g2'))->toBe(['feedback' => [], 'facets' => []]);

    $store->forget('g1');

    expect(Cache::has('sommelier:anonymous:g1'))->toBeFalse();
});

it('gives an empty document for a value that is not a document', function (mixed $value): void {
    Cache::put('sommelier:anonymous:g1', $value);

    expect(resolve(CacheAnonymousStore::class)->get('g1'))->toBe(['feedback' => [], 'facets' => []]);
})->with([
    'a string' => ['x'],
    'rows that are not lists' => [['feedback' => 'x', 'facets' => 'y']],
]);

it('keeps a document for the life of the config', function (): void {
    $store = resolve(CacheAnonymousStore::class);
    $store->update('g1', fn (array $document): array => ['feedback' => [], 'facets' => ['country' => ['in' => 1]]]);

    $this->travel(config()->integer('sommelier.anonymous.ttl_minutes') - 1)->minutes();

    expect($store->get('g1')['facets'])->toBe(['country' => ['in' => 1]]);

    $this->travel(1)->minutes();

    expect($store->get('g1')['facets'])->toBe([]);
});

it('forgets a document when the change gives null', function (): void {
    $store = resolve(CacheAnonymousStore::class);
    $store->update('g1', fn (array $document): array => ['feedback' => [], 'facets' => ['country' => ['in' => 1]]]);

    $store->update('g1', fn (array $document): null => null);

    expect(Cache::has('sommelier:anonymous:g1'))->toBeFalse();
});
