<?php

declare(strict_types=1);

namespace Vtech9\Sommelier\Engines\Gorse;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Vtech9\Sommelier\Exceptions\EngineFailed;

final readonly class GorseClient
{
    public function __construct(
        #[Config('sommelier.gorse.endpoint')] private string $endpoint,
        #[Config('sommelier.gorse.api_key')] private ?string $apiKey,
        #[Config('sommelier.gorse.timeout')] private float $timeout,
        #[Config('sommelier.gorse.sync_timeout')] private float $syncTimeout,
    ) {}

    /**
     * @param  array<string, string|int|list<string>|null>  $query
     * @param  array<array-key, mixed>|null  $body
     * @param  array<string, string>  $headers
     *
     * @throws EngineFailed
     */
    public function read(string $method, string $path, array $query = [], ?array $body = null, array $headers = []): mixed
    {
        return $this->send($this->timeout, $method, $path, $query, $body, $headers);
    }

    /**
     * @param  array<array-key, mixed>|null  $body
     *
     * @throws EngineFailed
     */
    public function write(string $method, string $path, ?array $body = null): mixed
    {
        return $this->send($this->syncTimeout, $method, $path, [], $body, []);
    }

    /**
     * @param  array<string, string|int|list<string>|null>  $query
     * @param  array<array-key, mixed>|null  $body
     * @param  array<string, string>  $headers
     */
    private function send(float $timeout, string $method, string $path, array $query, ?array $body, array $headers): mixed
    {
        $request = Http::timeout($timeout)
            ->connectTimeout($timeout)
            ->acceptJson()
            ->asJson()
            ->withHeaders($headers)
            ->when($this->apiKey !== null && $this->apiKey !== '', fn (PendingRequest $request): PendingRequest => $request->withHeader('X-API-Key', (string) $this->apiKey));

        try {
            $response = $request->send($method, $this->url($path, $query), $body === null ? [] : ['json' => $body]);
        } catch (ConnectionException $connectionException) {
            throw EngineFailed::toConnect('Gorse', $method, $path, $connectionException);
        }

        if ($response->failed()) {
            throw EngineFailed::withStatus('Gorse', $method, $path, $response->status());
        }

        return $response->json();
    }

    /**
     * @param  array<string, string|int|list<string>|null>  $query
     */
    private function url(string $path, array $query): string
    {
        $pairs = collect($query)
            ->flatMap(fn (string|int|array|null $value, string $key): array => array_map(
                fn (string|int $part): string => rawurlencode($key).'='.rawurlencode((string) $part),
                $value === null ? [] : (array) $value,
            ));

        return mb_rtrim($this->endpoint, '/').$path.($pairs->isEmpty() ? '' : '?'.$pairs->implode('&'));
    }
}
