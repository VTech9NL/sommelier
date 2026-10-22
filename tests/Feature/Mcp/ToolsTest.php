<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Vtech9\Sommelier\Data\Feedback;
use Vtech9\Sommelier\Data\Item;
use Vtech9\Sommelier\Data\Score;
use Vtech9\Sommelier\Data\User;
use Vtech9\Sommelier\Exceptions\EngineFailed;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Mcp\SommelierTools;
use Vtech9\Sommelier\Mcp\Tools\FindItemTool;
use Vtech9\Sommelier\Mcp\Tools\FindUserTool;
use Vtech9\Sommelier\Mcp\Tools\HealthTool;
use Vtech9\Sommelier\Mcp\Tools\ListUserFeedbackTool;
use Vtech9\Sommelier\Mcp\Tools\RunScenarioTool;
use Vtech9\Sommelier\Tests\Fixtures\Scenarios\ForYou;
use Vtech9\Sommelier\Tests\Fixtures\TestServer;

it('lists only read tools', function (): void {
    expect(SommelierTools::all())->toBe([
        HealthTool::class,
        RunScenarioTool::class,
        FindItemTool::class,
        FindUserTool::class,
        ListUserFeedbackTool::class,
    ]);

    foreach (SommelierTools::all() as $tool) {
        expect(new ReflectionClass($tool)->getAttributes(IsReadOnly::class))->toHaveCount(1);
    }
});

it('gives the health of the engine', function (): void {
    Sommelier::fake();

    TestServer::tool(HealthTool::class)
        ->assertOk()
        ->assertName('sommelier-health')
        ->assertSee(['"driver":"null"', '"breaker":"closed"', '"ready":true']);
});

it('gives the scores of a scenario', function (): void {
    Sommelier::fake()->recommendUsing(fn (): Collection => collect([new Score('i1', 0.9)]));

    TestServer::tool(RunScenarioTool::class, ['scenario' => ForYou::class, 'user' => 'u1', 'limit' => 3])
        ->assertOk()
        ->assertSee('[{"id":"i1","score":0.9}]');
});

it('may not run a class that is not a scenario', function (): void {
    TestServer::tool(RunScenarioTool::class, ['scenario' => stdClass::class])
        ->assertHasErrors(['The class [stdClass] is not a scenario.']);
});

it('finds an item and a user', function (): void {
    $fake = Sommelier::fake();
    $fake->upsertItems([new Item('i1', ['c1'], ['tag' => 'a'], timestamp: CarbonImmutable::parse('2026-10-22 10:00:00'))]);
    $fake->upsertUser(new User('u1', ['lang' => 'hi']));

    TestServer::tool(FindItemTool::class, ['id' => 'i1'])
        ->assertOk()
        ->assertSee(['"id":"i1"', '"categories":["c1"]', '"timestamp":"2026-10-22T10:00:00+00:00"']);
    TestServer::tool(FindUserTool::class, ['id' => 'u1'])
        ->assertOk()
        ->assertSee(['"id":"u1"', '"labels":{"lang":"hi"}']);
});

it('says when the engine does not know an item or a user', function (string $tool): void {
    Sommelier::fake();

    TestServer::tool($tool, ['id' => 'x404'])->assertOk()->assertSee('The engine does not know [x404].');
})->with([FindItemTool::class, FindUserTool::class]);

it('lists the feedback of a user', function (): void {
    Sommelier::fake()->insertFeedback([new Feedback('like', 'u1', 'i1', 1.0, CarbonImmutable::parse('2026-10-22 10:00:00'))]);

    TestServer::tool(ListUserFeedbackTool::class, ['user' => 'u1', 'type' => 'like', 'limit' => 5])
        ->assertOk()
        ->assertSee('"item_id":"i1"');
});

it('answers with an error when the engine fails', function (string $tool, array $arguments): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));

    TestServer::tool($tool, $arguments)->assertHasErrors(['The engine failed: down']);
})->with([
    'find item' => [FindItemTool::class, ['id' => 'i1']],
    'find user' => [FindUserTool::class, ['id' => 'u1']],
    'feedback' => [ListUserFeedbackTool::class, ['user' => 'u1']],
]);

it('gives the fallback, not an error, when a scenario fails', function (): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));

    TestServer::tool(RunScenarioTool::class, ['scenario' => ForYou::class])->assertOk()->assertSee('[]');
});

it('gives a health that is not ready when the engine fails', function (): void {
    Sommelier::fake()->failWith(new EngineFailed('down'));

    TestServer::tool(HealthTool::class)->assertOk()->assertSee(['"ready":false', '"message":"down"']);
});

it('asks for the input that each tool needs', function (string $tool, array $properties, array $required): void {
    $schema = resolve($tool)->toArray()['inputSchema'];

    expect(array_keys((array) ($schema['properties'] ?? [])))->toBe($properties)
        ->and($schema['required'] ?? [])->toBe($required);
})->with([
    'health' => [HealthTool::class, [], []],
    'run scenario' => [RunScenarioTool::class, ['scenario', 'user', 'item', 'limit'], ['scenario']],
    'find item' => [FindItemTool::class, ['id'], ['id']],
    'find user' => [FindUserTool::class, ['id'], ['id']],
    'feedback' => [ListUserFeedbackTool::class, ['user', 'type', 'limit'], ['user']],
]);
