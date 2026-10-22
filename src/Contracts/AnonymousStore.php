<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Contracts;

use Closure;

/**
 * @phpstan-type AnonymousFeedback array{type: string, item: string, value: float, at: string}
 * @phpstan-type AnonymousDocument array{feedback: list<AnonymousFeedback>, facets: array<string, array<string, int>>}
 */
interface AnonymousStore
{
    /**
     * @return AnonymousDocument
     */
    public function get(string $id): array;

    /**
     * Reads, changes and writes the document under a lock of the id.
     *
     * @param  Closure(AnonymousDocument): AnonymousDocument  $change
     */
    public function update(string $id, Closure $change): void;

    /**
     * Reads and forgets the document under a lock of the id.
     *
     * @return AnonymousDocument
     */
    public function pull(string $id): array;
}
