<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Observers;

use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Vtech9\Sommelier\Jobs\DeleteItem;
use Vtech9\Sommelier\Jobs\UpsertItem;

final readonly class RecommendableObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        #[Config('sommelier.auto_sync')] private bool $autoSync,
    ) {}

    public function created(Model $model): void
    {
        if ($this->autoSync) {
            dispatch(new UpsertItem($model));
        }
    }

    public function updated(Model $model): void
    {
        assert(method_exists($model, 'recommendableAttributesChanged'));

        if ($this->autoSync && $model->recommendableAttributesChanged() === true) {
            dispatch(new UpsertItem($model));
        }
    }

    public function deleted(Model $model): void
    {
        assert(method_exists($model, 'recommendableId'));
        $id = $model->recommendableId();
        assert(is_string($id));

        if ($this->autoSync) {
            dispatch(new DeleteItem($id));
        }
    }
}
