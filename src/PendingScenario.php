<?php

declare(strict_types=1);

namespace Vtech9\Sommelier;

use BackedEnum;
use Closure;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Vtech9\Sommelier\Contracts\Engine;
use Vtech9\Sommelier\Contracts\NamedRecommender;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Engines\NullEngine;
use Vtech9\Sommelier\Enums\ScenarioKind;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Support\CircuitBreaker;

final class PendingScenario
{
    private ?string $userId = null;

    private Item|string|null $item = null;

    /** @var list<string> */
    private array $values = [];

    private ?int $limit = null;

    private int $offset = 0;

    /** @var list<BackedEnum>|null */
    private ?array $facets = null;

    /** @var (Closure(): Collection<int, string>)|null */
    private ?Closure $fallback = null;

    public function __construct(
        private readonly Scenario $scenario,
        private readonly EngineManager $manager,
        private readonly CircuitBreaker $breaker,
    ) {}

    public function for(?string $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function around(Item|string $item): self
    {
        $this->item = $item;

        return $this;
    }

    /**
     * @param  string|list<string>  $value
     */
    public function where(BackedEnum $facet, string|array $value): self
    {
        $this->values = [...$this->values, ...(array) $value];

        return $this;
    }

    public function take(int $limit): self
    {
        $this->limit = max(1, $limit);

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);

        return $this;
    }

    /**
     * @param  list<BackedEnum>  $facets
     */
    public function using(array $facets): self
    {
        $this->facets = $facets;

        return $this;
    }

    /**
     * @param  Closure(): Collection<int, string>  $fallback
     */
    public function fallback(Closure $fallback): self
    {
        $this->fallback = $fallback;

        return $this;
    }

    /**
     * @return Collection<int, Score>
     */
    public function get(): Collection
    {
        $this->ensureContext();

        $engine = $this->manager->engine();

        if ($engine instanceof NullEngine || ! $this->breaker->allows()) {
            return $this->fallbackScores();
        }

        try {
            $scores = $this->recommend($engine);
        } catch (EngineFailed $engineFailed) {
            report_if($this->breaker->recordFailure(), $engineFailed);

            return $this->fallbackScores();
        }

        $this->breaker->recordSuccess();

        return $scores;
    }

    /**
     * @return Collection<int, Score>
     */
    private function recommend(Engine $engine): Collection
    {
        $facetLists = [$this->facets ?? $this->scenario->facets(), ...$this->scenario->fallbacks()];
        $item = $this->contextItem($engine, $facetLists);
        $scores = collect();

        foreach ($facetLists as $facets) {
            $scores = $engine->recommend($this->query($item, $facets))
                ->reject(fn (Score $score): bool => $score->id === $this->itemId())
                ->values();

            if ($scores->isNotEmpty()) {
                break;
            }
        }

        return $scores;
    }

    /**
     * @param  list<BackedEnum>  $facets
     */
    private function query(?Item $item, array $facets): Query
    {
        $fromItem = collect($facets)->flatMap(fn (BackedEnum $facet): array => (array) ($item?->labels[(string) $facet->value] ?? []))->all();

        return new Query(
            kind: $this->scenario->kind(),
            userId: $this->userId,
            itemId: $this->itemId(),
            categories: array_values(array_unique([...$fromItem, ...$this->values])),
            recommender: $this->scenario->recommender()?->recommenderName(),
            limit: $this->limit(),
            offset: $this->offset,
        );
    }

    /**
     * @param  list<list<BackedEnum>>  $facetLists
     */
    private function contextItem(Engine $engine, array $facetLists): ?Item
    {
        if (! is_string($this->item) || collect($facetLists)->flatten()->isEmpty()) {
            return $this->item instanceof Item ? $this->item : null;
        }

        return $engine->findItem($this->item);
    }

    private function itemId(): ?string
    {
        return $this->item instanceof Item ? $this->item->id : $this->item;
    }

    private function limit(): int
    {
        return $this->limit ?? $this->scenario->limit();
    }

    private function ensureContext(): void
    {
        $kind = $this->scenario->kind();

        $missing = match (true) {
            $kind === ScenarioKind::ItemToItem && $this->item === null => 'around()',
            $kind === ScenarioKind::Collaborative && $this->userId === null => 'for()',
            in_array($kind, [ScenarioKind::ItemToItem, ScenarioKind::NonPersonalized], true)
                && ! $this->scenario->recommender() instanceof NamedRecommender => 'recommender()',
            default => null,
        };

        if ($missing !== null) {
            throw new InvalidArgumentException("The {$kind->value} scenario needs {$missing}.");
        }
    }

    /**
     * @return Collection<int, Score>
     */
    private function fallbackScores(): Collection
    {
        if (! $this->fallback instanceof Closure) {
            return collect();
        }

        return ($this->fallback)()
            ->reject(fn (string $id): bool => $id === $this->itemId())
            ->take($this->limit())
            ->map(fn (string $id): Score => new Score($id, null))
            ->values();
    }
}
