<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Testing;

use Closure;
use Illuminate\Support\Collection;
use Override;
use PHPUnit\Framework\Assert;
use Throwable;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;

final class FakeEngine implements Engine
{
    /** @var array<string, Item> */
    private array $items = [];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Feedback> */
    private array $feedback = [];

    /** @var list<string> */
    private array $upsertedItemIds = [];

    /** @var list<string> */
    private array $upsertedUserIds = [];

    /** @var list<Query> */
    private array $queries = [];

    /** @var list<string> */
    private array $deletedItemIds = [];

    /** @var list<string> */
    private array $deletedUserIds = [];

    private int $calls = 0;

    /** @var (Closure(Query, list<Feedback>): Collection<int, Score>)|null */
    private ?Closure $recommender = null;

    private ?Throwable $failure = null;

    /**
     * @param  Closure(Query, list<Feedback>): Collection<int, Score>  $recommender
     */
    public function recommendUsing(Closure $recommender): self
    {
        $this->recommender = $recommender;

        return $this;
    }

    public function failWith(Throwable $failure): self
    {
        $this->failure = $failure;

        return $this;
    }

    #[Override]
    public function recommend(Query $query): Collection
    {
        return $this->recommendForSession($query, []);
    }

    #[Override]
    public function recommendForSession(Query $query, array $feedback): Collection
    {
        $this->call();
        $this->queries[] = $query;

        return $this->recommender instanceof Closure ? ($this->recommender)($query, $feedback) : collect();
    }

    #[Override]
    public function upsertItems(array $items): void
    {
        $this->call();

        foreach ($items as $item) {
            $this->items[$item->id] = $item;
            $this->upsertedItemIds[] = $item->id;
        }
    }

    #[Override]
    public function deleteItem(string $id): void
    {
        $this->call();

        unset($this->items[$id]);
        $this->deletedItemIds[] = $id;
    }

    #[Override]
    public function upsertUser(User $user): void
    {
        $this->call();

        $this->users[$user->id] = $user;
        $this->upsertedUserIds[] = $user->id;
    }

    #[Override]
    public function deleteUser(string $id): void
    {
        $this->call();

        unset($this->users[$id]);
        $this->deletedUserIds[] = $id;
    }

    #[Override]
    public function insertFeedback(array $feedback): void
    {
        $this->call();

        foreach ($feedback as $entry) {
            $this->feedback[$this->feedbackKey($entry->type, $entry->userId, $entry->itemId)] = $entry;
        }
    }

    #[Override]
    public function findItem(string $id): ?Item
    {
        $this->call();

        return $this->items[$id] ?? null;
    }

    #[Override]
    public function findUser(string $id): ?User
    {
        $this->call();

        return $this->users[$id] ?? null;
    }

    #[Override]
    public function userFeedback(string $userId, ?string $type, int $limit): Collection
    {
        $this->call();

        return collect(array_values($this->feedback))
            ->filter(fn (Feedback $entry): bool => $entry->userId === $userId && ($type === null || $entry->type === $type))
            ->take($limit)
            ->values();
    }

    #[Override]
    public function health(): HealthStatus
    {
        $this->call();

        return new HealthStatus(ready: true);
    }

    /**
     * @return list<Query>
     */
    public function recommended(): array
    {
        return $this->queries;
    }

    public function assertRecommended(Query $query): void
    {
        Assert::assertContainsEquals($query, $this->queries, 'The query was not sent to the engine.');
    }

    public function assertItemUpserted(string $id): void
    {
        Assert::assertContains($id, $this->upsertedItemIds, "The item [{$id}] was not upserted.");
    }

    public function assertItemNotUpserted(string $id): void
    {
        Assert::assertNotContains($id, $this->upsertedItemIds, "The item [{$id}] was upserted.");
    }

    public function assertItemDeleted(string $id): void
    {
        Assert::assertContains($id, $this->deletedItemIds, "The item [{$id}] was not deleted.");
    }

    public function assertUserDeleted(string $id): void
    {
        Assert::assertContains($id, $this->deletedUserIds, "The user [{$id}] was not deleted.");
    }

    public function assertUserUpserted(string $id): void
    {
        Assert::assertContains($id, $this->upsertedUserIds, "The user [{$id}] was not upserted.");
    }

    public function assertFeedbackInserted(string $type, string $userId, string $itemId): void
    {
        Assert::assertArrayHasKey(
            $this->feedbackKey($type, $userId, $itemId),
            $this->feedback,
            "The feedback [{$type}] of [{$userId}] on [{$itemId}] was not inserted.",
        );
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame(0, $this->calls, 'Calls were sent to the engine.');
    }

    private function feedbackKey(string $type, string $userId, string $itemId): string
    {
        return implode("\0", [$type, $userId, $itemId]);
    }

    private function call(): void
    {
        $this->calls++;

        if ($this->failure instanceof Throwable) {
            throw $this->failure;
        }
    }
}
