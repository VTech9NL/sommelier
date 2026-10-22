<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Engines\Gorse;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Override;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\HealthStatus;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;

final readonly class GorseEngine implements Engine
{
    private const string TIMESTAMP = 'Y-m-d\TH:i:s\Z';

    public function __construct(private GorseClient $client) {}

    #[Override]
    public function recommend(Query $query): Collection
    {
        if ($query->kind === ScenarioKind::Recommend && $query->userId === null) {
            return $this->recommendForSession($query, []);
        }

        $page = ['n' => $query->limit, 'offset' => $query->offset];
        $first = ['category' => $query->categories[0] ?? null, ...$page];
        $all = ['category' => $query->categories, ...$page];

        $rows = match ($query->kind) {
            ScenarioKind::Recommend => $this->client->read('GET', '/api/recommend/'.rawurlencode((string) $query->userId), $all, headers: ['X-API-Version' => '2']),
            ScenarioKind::ItemToItem => $this->client->read('GET', '/api/item-to-item/'.rawurlencode((string) $query->recommender).'/'.rawurlencode((string) $query->itemId), [...$all, 'user-id' => $query->userId]),
            ScenarioKind::Latest => $this->client->read('GET', '/api/latest', [...$first, 'user-id' => $query->userId]),
            ScenarioKind::NonPersonalized => $this->client->read('GET', '/api/non-personalized/'.rawurlencode((string) $query->recommender), [...$first, 'user-id' => $query->userId]),
            ScenarioKind::Collaborative => $this->client->read('GET', '/api/collaborative-filtering/'.rawurlencode((string) $query->userId), $first),
        };

        return $this->rows($rows)->map(fn (Fluent $row): Score => $this->score($row));
    }

    #[Override]
    public function recommendForSession(Query $query, array $feedback): Collection
    {
        $rows = $this->client->read(
            'POST',
            '/api/session/recommend',
            ['category' => $query->categories, 'n' => $query->limit, 'offset' => $query->offset],
            array_map($this->feedbackRow(...), $feedback),
        );

        return $this->rows($rows)->map(fn (Fluent $row): Score => $this->score($row));
    }

    #[Override]
    public function upsertItems(array $items): void
    {
        if ($items === []) {
            return;
        }

        $this->client->write('POST', '/api/items', array_map($this->itemRow(...), $items));
    }

    #[Override]
    public function deleteItem(string $id): void
    {
        $this->client->write('DELETE', '/api/item/'.rawurlencode($id));
    }

    #[Override]
    public function upsertUser(User $user): void
    {
        $this->client->write('POST', '/api/user', [
            'UserId' => $user->id,
            'Labels' => $user->labels,
            'Comment' => $user->comment ?? '',
        ]);
    }

    #[Override]
    public function deleteUser(string $id): void
    {
        $this->client->write('DELETE', '/api/user/'.rawurlencode($id));
    }

    #[Override]
    public function insertFeedback(array $feedback): void
    {
        if ($feedback === []) {
            return;
        }

        $this->client->write('POST', '/api/feedback', array_map($this->feedbackRow(...), $feedback));
    }

    #[Override]
    public function findItem(string $id): ?Item
    {
        $row = $this->find('/api/item/'.rawurlencode($id));

        return $row instanceof Fluent ? new Item(
            id: $row->string('ItemId')->toString(),
            categories: $this->strings($row->array('Categories')),
            labels: $this->labels($row->array('Labels')),
            hidden: $row->boolean('IsHidden'),
            timestamp: CarbonImmutable::parse($row->string('Timestamp')->toString()),
            comment: $row->string('Comment')->toString() ?: null,
        ) : null;
    }

    #[Override]
    public function findUser(string $id): ?User
    {
        $row = $this->find('/api/user/'.rawurlencode($id));

        return $row instanceof Fluent ? new User(
            id: $row->string('UserId')->toString(),
            labels: $this->labels($row->array('Labels')),
            comment: $row->string('Comment')->toString() ?: null,
        ) : null;
    }

    #[Override]
    public function userFeedback(string $userId, ?string $type, int $limit): Collection
    {
        $path = '/api/user/'.rawurlencode($userId).'/feedback'.($type === null ? '' : '/'.rawurlencode($type));

        return $this->rows($this->client->read('GET', $path))
            ->take($limit)
            ->map(fn (Fluent $row): Feedback => new Feedback(
                type: $row->string('FeedbackType')->toString(),
                userId: $row->string('UserId')->toString(),
                itemId: $row->string('ItemId')->toString(),
                value: $row->float('Value'),
                timestamp: CarbonImmutable::parse($row->string('Timestamp')->toString()),
            ))
            ->values();
    }

    #[Override]
    public function health(): HealthStatus
    {
        try {
            $row = new Fluent((array) $this->client->read('GET', '/api/health/ready'));
        } catch (EngineFailed $engineFailed) {
            return new HealthStatus(false, $engineFailed->getMessage());
        }

        return new HealthStatus($row->boolean('Ready'));
    }

    /**
     * @return Fluent<array-key, mixed>|null
     */
    private function find(string $path): ?Fluent
    {
        try {
            return new Fluent((array) $this->client->read('GET', $path));
        } catch (EngineFailed $engineFailed) {
            if ($engineFailed->getCode() === 404) {
                return null;
            }

            throw $engineFailed;
        }
    }

    /**
     * @return Collection<int, Fluent<array-key, mixed>>
     */
    private function rows(mixed $rows): Collection
    {
        return collect(is_array($rows) ? array_values($rows) : [])
            ->map(fn (mixed $row): Fluent => new Fluent((array) $row));
    }

    /**
     * @param  Fluent<array-key, mixed>  $row
     */
    private function score(Fluent $row): Score
    {
        return new Score($row->string('Id')->toString(), is_numeric($row->get('Score')) ? $row->float('Score') : null);
    }

    /**
     * @return array<string, mixed>
     */
    private function itemRow(Item $item): array
    {
        return [
            'ItemId' => $item->id,
            'IsHidden' => $item->hidden,
            'Categories' => $item->categories,
            'Timestamp' => $item->timestamp->utc()->format(self::TIMESTAMP),
            'Labels' => $item->labels,
            'Comment' => $item->comment ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function feedbackRow(Feedback $feedback): array
    {
        return [
            'FeedbackType' => $feedback->type,
            'UserId' => $feedback->userId,
            'ItemId' => $feedback->itemId,
            'Value' => $feedback->value,
            'Timestamp' => $feedback->timestamp->utc()->format(self::TIMESTAMP),
            'Comment' => '',
        ];
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private function strings(array $values): array
    {
        return array_values(array_filter($values, is_string(...)));
    }

    /**
     * @param  array<array-key, mixed>  $labels
     * @return array<string, string|list<string>>
     */
    private function labels(array $labels): array
    {
        $clean = [];

        foreach ($labels as $key => $value) {
            if (is_string($value)) {
                $clean[(string) $key] = $value;
            } elseif (is_array($value) && array_is_list($value)) {
                $clean[(string) $key] = $this->strings($value);
            }
        }

        return $clean;
    }
}
