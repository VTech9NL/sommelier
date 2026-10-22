<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Contracts;

use Illuminate\Support\Collection;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Exceptions\EngineFailed;

/**
 * @throws EngineFailed on each method, when the engine fails
 */
interface Engine
{
    /**
     * @return Collection<int, Score>
     */
    public function recommend(Query $query): Collection;

    /**
     * @param  list<Feedback>  $feedback
     * @return Collection<int, Score>
     */
    public function recommendForSession(Query $query, array $feedback): Collection;

    /**
     * @param  list<Item>  $items
     */
    public function upsertItems(array $items): void;

    public function deleteItem(string $id): void;

    public function upsertUser(User $user): void;

    public function deleteUser(string $id): void;

    /**
     * @param  list<Feedback>  $feedback
     */
    public function insertFeedback(array $feedback): void;

    public function findItem(string $id): ?Item;

    public function findUser(string $id): ?User;

    /**
     * @return Collection<int, Feedback>
     */
    public function userFeedback(string $userId, ?string $type, int $limit): Collection;

    public function health(): HealthStatus;
}
