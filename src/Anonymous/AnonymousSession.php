<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Anonymous;

use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Collection;
use Vtech9\Sommelier\Contracts\AnonymousStore;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Jobs\InsertFeedback;
use Vtech9\Sommelier\Jobs\UpdateUserLabels;
use Vtech9\Sommelier\Support\EngineGuard;

/**
 * @phpstan-import-type AnonymousFeedback from AnonymousStore
 */
final readonly class AnonymousSession
{
    public function __construct(
        private string $anonymousId,
        private AnonymousStore $store,
        private EngineGuard $guard,
        private int $maxFeedback,
    ) {}

    public function record(string $itemId, string $type, float $value = 1.0): void
    {
        $document = $this->store->get($this->anonymousId);
        $feedback = [...$document['feedback'], ['type' => $type, 'item' => $itemId, 'value' => $value, 'at' => CarbonImmutable::now()->toIso8601String()]];
        $document['feedback'] = array_slice($feedback, -max(1, $this->maxFeedback));

        $this->store->put($this->anonymousId, $document);
    }

    public function recordFacet(BackedEnum $facet, string $value): void
    {
        $document = $this->store->get($this->anonymousId);
        $document['facets'][(string) $facet->value][$value] = ($document['facets'][(string) $facet->value][$value] ?? 0) + 1;

        $this->store->put($this->anonymousId, $document);
    }

    /**
     * @param  list<string>  $categories
     * @param  (Closure(): Collection<int, string>)|null  $fallback
     * @return Collection<int, Score>
     */
    public function recommend(int $limit, int $offset, array $categories, ?Closure $fallback = null): Collection
    {
        $limit = max(1, $limit);

        return $this->guard->recommend(
            fn (Engine $engine): Collection => $engine->recommendForSession(
                new Query(ScenarioKind::Recommend, categories: $categories, limit: $limit, offset: max(0, $offset)),
                $this->feedback(''),
            ),
            fn (): Collection => EngineGuard::fallbackScores($fallback, $limit),
        );
    }

    public function claim(string $userId): void
    {
        $document = $this->store->get($this->anonymousId);

        foreach ($this->feedback($userId) as $feedback) {
            dispatch(new InsertFeedback($feedback));
        }

        if ($document['facets'] !== []) {
            dispatch(new UpdateUserLabels($userId, array_map(function (array $counts): array {
                arsort($counts);

                return array_map(strval(...), array_keys($counts));
            }, $document['facets'])));
        }

        $this->forget();
    }

    public function forget(): void
    {
        $this->store->forget($this->anonymousId);
    }

    /**
     * @return list<Feedback>
     */
    private function feedback(string $userId): array
    {
        return array_map(
            fn (array $row): Feedback => new Feedback($row['type'], $userId, $row['item'], $row['value'], CarbonImmutable::parse($row['at'])),
            $this->store->get($this->anonymousId)['feedback'],
        );
    }
}
