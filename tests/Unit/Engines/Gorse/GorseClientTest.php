<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Vtech9\Sommelier\Engines\Gorse\GorseClient;
use Vtech9\Sommelier\Exceptions\EngineFailed;

beforeEach(function (): void {
    config()->set('sommelier.gorse.endpoint', 'http://gorse.test/');
    config()->set('sommelier.gorse.api_key', 'gorse-key');
});

it('sends the api key', function (): void {
    Http::fake(['gorse.test/*' => Http::response([])]);

    resolve(GorseClient::class)->read('GET', '/api/latest');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gorse.test/api/latest'
        && $request->header('X-API-Key') === [config('sommelier.gorse.api_key')]
        && $request->header('Accept') === ['application/json']);
});

it('does not send a key that is not set', function (): void {
    config()->set('sommelier.gorse.api_key');
    Http::fake(['gorse.test/*' => Http::response([])]);

    resolve(GorseClient::class)->read('GET', '/api/latest');

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-API-Key'));
});

it('repeats a key in the query for each value of a list', function (): void {
    Http::fake(['gorse.test/*' => Http::response([])]);

    resolve(GorseClient::class)->read('GET', '/api/latest', ['category' => ['a b', 'c'], 'n' => 5, 'user-id' => null]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gorse.test/api/latest?category=a%20b&category=c&n=5');
});

it('gives the decoded body', function (): void {
    Http::fake(['gorse.test/*' => Http::response(['RowAffected' => 1])]);

    expect(resolve(GorseClient::class)->write('POST', '/api/user', ['UserId' => 'u1']))->toBe(['RowAffected' => 1]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->data() === ['UserId' => 'u1']);
});

it('uses the short timeout to read and the long timeout to write', function (string $method, string $timeout): void {
    $options = [];
    Http::fake(function (Request $request, array $sent) use (&$options) {
        $options = $sent;

        return Http::response([]);
    });

    resolve(GorseClient::class)->{$method}('GET', '/api/latest');

    expect($options['timeout'])->toBe(config("sommelier.gorse.{$timeout}"))
        ->and($options['connect_timeout'])->toBe(config("sommelier.gorse.{$timeout}"));
})->with([
    'read' => ['read', 'timeout'],
    'write' => ['write', 'sync_timeout'],
]);

it('fails with the status and the path', function (): void {
    Http::fake(['gorse.test/*' => Http::response(['Error' => 'down'], 503)]);

    expect(fn (): mixed => resolve(GorseClient::class)->read('GET', '/api/latest'))
        ->toThrow(function (EngineFailed $failed): void {
            expect($failed->getMessage())->toBe('Gorse GET /api/latest failed with status 503.')
                ->and($failed->getCode())->toBe(503);
        });
});

it('fails when it cannot connect', function (): void {
    Http::fake(['gorse.test/*' => Http::failedConnection()]);

    expect(fn (): mixed => resolve(GorseClient::class)->read('GET', '/api/latest'))
        ->toThrow(EngineFailed::class, 'Gorse GET /api/latest failed to connect.');
});
