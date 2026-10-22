<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Concerns\Recommendable;

/**
 * @property-read int $id
 * @property-read string $title
 * @property-read string $topic
 * @property-read bool $published
 * @property-read int $views
 */
#[Unguarded]
final class Article extends Model
{
    use Recommendable;

    /**
     * @return list<string>
     */
    public function recommendableAttributes(): array
    {
        return ['topic', 'published'];
    }

    /**
     * @return list<string>
     */
    public function recommendableCategories(): array
    {
        return [$this->topic];
    }

    /**
     * @return array<string, string>
     */
    public function recommendableLabels(): array
    {
        return ['topic' => $this->topic];
    }

    public function recommendableHidden(): bool
    {
        return ! $this->published;
    }

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }
}
