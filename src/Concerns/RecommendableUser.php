<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Jobs\InsertFeedback;
use Vtech9\Sommelier\Observers\RecommendableUserObserver;

/**
 * @phpstan-require-extends Model
 */
trait RecommendableUser
{
    /**
     * @return list<string>
     */
    abstract public function recommendableAttributes(): array;

    public static function bootRecommendableUser(): void
    {
        static::whenBooted(fn () => static::observe(RecommendableUserObserver::class));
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

    public function toRecommendableUser(): User
    {
        return new User($this->recommendableId(), $this->recommendableLabels());
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function recommendableLabels(): array
    {
        return [];
    }

    public function recordFeedback(string $itemId, string $type, float $value = 1.0): void
    {
        dispatch(new InsertFeedback(new Feedback($type, $this->recommendableId(), $itemId, $value, CarbonImmutable::now())));
    }
}
