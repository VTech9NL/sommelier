<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Query;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Engines\NullEngine;
use Vtech9\Sommelier\Enums\ScenarioKind;

it('gives no recommendations', function (): void {
    $engine = new NullEngine;
    $query = new Query(ScenarioKind::Recommend, userId: 'u1');
    $feedback = [new Feedback('like', 'guest', 'i1', 1.0, CarbonImmutable::now())];

    $engine->upsertItems([new Item('i1', timestamp: CarbonImmutable::now())]);
    $engine->upsertUser(new User('u1'));
    $engine->insertFeedback($feedback);
    $engine->deleteItem('i1');
    $engine->deleteUser('u1');

    expect($engine->recommend($query))->toBeEmpty()
        ->and($engine->recommendForSession($query, $feedback))->toBeEmpty()
        ->and($engine->findItem('i1'))->toBeNull()
        ->and($engine->findUser('u1'))->toBeNull()
        ->and($engine->userFeedback('u1', null, 10))->toBeEmpty();
});

it('is always ready', function (): void {
    expect((new NullEngine)->health()->ready)->toBeTrue();
});
