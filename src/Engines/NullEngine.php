<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Engines;

use Illuminate\Support\Collection;
use Override;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\User;

final readonly class NullEngine implements Engine
{
    #[Override]
    public function recommend(Query $query): Collection
    {
        return collect();
    }

    #[Override]
    public function recommendForSession(Query $query, array $feedback): Collection
    {
        return collect();
    }

    #[Override]
    public function upsertItems(array $items): void {}

    #[Override]
    public function deleteItem(string $id): void {}

    #[Override]
    public function upsertUser(User $user): void {}

    #[Override]
    public function deleteUser(string $id): void {}

    #[Override]
    public function insertFeedback(array $feedback): void {}

    #[Override]
    public function findItem(string $id): ?Item
    {
        return null;
    }

    #[Override]
    public function findUser(string $id): ?User
    {
        return null;
    }

    #[Override]
    public function userFeedback(string $userId, ?string $type, int $limit): Collection
    {
        return collect();
    }

    #[Override]
    public function health(): HealthStatus
    {
        return new HealthStatus(ready: true);
    }
}
