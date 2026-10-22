<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Anonymous;

use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Fluent;
use Override;
use Vtech9\Sommelier\Contracts\AnonymousStore;

/**
 * @phpstan-import-type AnonymousDocument from AnonymousStore
 * @phpstan-import-type AnonymousFeedback from AnonymousStore
 */
final readonly class CacheAnonymousStore implements AnonymousStore
{
    public function __construct(
        private Repository $cache,
        #[Config('sommelier.anonymous.ttl_minutes')] private int $ttlMinutes,
    ) {}

    #[Override]
    public function get(string $id): array
    {
        $document = new Fluent((array) $this->cache->get($this->key($id)));

        return [
            'feedback' => array_values(array_map($this->feedback(...), array_filter($document->array('feedback'), is_array(...)))),
            'facets' => $this->facets($document->array('facets')),
        ];
    }

    #[Override]
    public function update(string $id, Closure $change): void
    {
        $this->locked($id, function () use ($id, $change): void {
            $this->cache->put($this->key($id), $change($this->get($id)), $this->ttlMinutes * 60);
        });
    }

    #[Override]
    public function pull(string $id): array
    {
        return $this->locked($id, function () use ($id): array {
            $document = $this->get($id);
            $this->cache->forget($this->key($id));

            return $document;
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    private function locked(string $id, Closure $callback): mixed
    {
        $store = $this->cache->getStore();
        assert($store instanceof LockProvider);

        return $store->lock('sommelier:anonymous-lock:'.$id, 10)->block(5, $callback);
    }

    private function key(string $id): string
    {
        return 'sommelier:anonymous:'.$id;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return AnonymousFeedback
     */
    private function feedback(array $row): array
    {
        $row = new Fluent($row);

        return [
            'type' => $row->string('type')->toString(),
            'item' => $row->string('item')->toString(),
            'value' => $row->float('value'),
            'at' => $row->string('at')->toString(),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $facets
     * @return array<string, array<string, int>>
     */
    private function facets(array $facets): array
    {
        $clean = [];

        foreach (array_filter($facets, is_array(...)) as $facet => $counts) {
            foreach (array_filter($counts, is_int(...)) as $value => $count) {
                $clean[(string) $facet][(string) $value] = $count;
            }
        }

        return $clean;
    }
}
