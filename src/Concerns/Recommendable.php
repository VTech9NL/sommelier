<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Concerns;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Observers\RecommendableObserver;

/**
 * @phpstan-require-extends Model
 */
trait Recommendable
{
    /**
     * @return list<string>
     */
    abstract public function recommendableAttributes(): array;

    public static function bootRecommendable(): void
    {
        static::whenBooted(fn () => static::observe(RecommendableObserver::class));
    }

    public function recommendableAttributesChanged(): bool
    {
        return $this->wasChanged($this->recommendableAttributes());
    }

    public function recommendableId(): string
    {
        $key = $this->getKey();
        assert(is_string($key) || is_int($key));

        return (string) $key;
    }

    public function toRecommendableItem(): Item
    {
        return new Item(
            id: $this->recommendableId(),
            categories: $this->recommendableCategories(),
            labels: $this->recommendableLabels(),
            hidden: $this->recommendableHidden(),
            timestamp: $this->recommendableTimestamp(),
        );
    }

    /**
     * @return list<string>
     */
    public function recommendableCategories(): array
    {
        return [];
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function recommendableLabels(): array
    {
        return [];
    }

    public function recommendableHidden(): bool
    {
        return false;
    }

    public function recommendableTimestamp(): CarbonImmutable
    {
        $column = $this->getCreatedAtColumn();
        $createdAt = $column === null ? null : $this->getAttribute($column);

        return $createdAt instanceof DateTimeInterface ? CarbonImmutable::instance($createdAt) : CarbonImmutable::now();
    }
}
