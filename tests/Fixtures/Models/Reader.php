<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Concerns\RecommendableUser;

/**
 * @property-read int $id
 * @property-read string $language
 */
#[Unguarded]
final class Reader extends Model
{
    use RecommendableUser;

    /**
     * @return list<string>
     */
    public function recommendableAttributes(): array
    {
        return ['language'];
    }

    /**
     * @return array<string, string>
     */
    public function recommendableLabels(): array
    {
        return ['language' => $this->language];
    }
}
