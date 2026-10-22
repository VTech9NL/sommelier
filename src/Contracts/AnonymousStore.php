<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Contracts;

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
     * @param  AnonymousDocument  $document
     */
    public function put(string $id, array $document): void;

    public function forget(string $id): void;
}
