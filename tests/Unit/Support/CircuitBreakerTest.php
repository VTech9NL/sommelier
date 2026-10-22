<?php

declare(strict_types=1);

use Vtech9\Sommelier\Enums\BreakerState;
use Vtech9\Sommelier\Support\CircuitBreaker;

function openBreaker(): CircuitBreaker
{
    $breaker = resolve(CircuitBreaker::class);

    foreach (range(1, config()->integer('sommelier.breaker.failures')) as $ignored) {
        $breaker->recordFailure();
    }

    return $breaker;
}

it('opens after the failures in the window', function (): void {
    $breaker = resolve(CircuitBreaker::class);

    foreach (range(1, config()->integer('sommelier.breaker.failures') - 1) as $ignored) {
        $breaker->recordFailure();
    }

    expect($breaker->allows())->toBeTrue();

    $breaker->recordFailure();

    expect($breaker->allows())->toBeFalse();
});

it('lets one call through after the cool down', function (): void {
    expect(resolve(CircuitBreaker::class)->state())->toBe(BreakerState::Closed);

    $breaker = openBreaker();

    $this->travel(config()->integer('sommelier.breaker.cooldown') - 1)->seconds();

    expect($breaker->allows())->toBeFalse()
        ->and($breaker->state())->toBe(BreakerState::Open);

    $this->travel(1)->seconds();

    expect($breaker->state())->toBe(BreakerState::HalfOpen)
        ->and($breaker->allows())->toBeTrue()
        ->and($breaker->allows())->toBeFalse();
});

it('opens again when the call after the cool down fails', function (): void {
    $breaker = openBreaker();
    $this->travel(config()->integer('sommelier.breaker.cooldown'))->seconds();
    $breaker->allows();

    $reported = $breaker->recordFailure();

    expect($reported)->toBeTrue()
        ->and($breaker->allows())->toBeFalse();

    $this->travel(config()->integer('sommelier.breaker.cooldown'))->seconds();

    expect($breaker->allows())->toBeTrue();
});

it('does not open again for a late failure while it is open', function (): void {
    $breaker = openBreaker();
    $this->travel(config()->integer('sommelier.breaker.cooldown') - 1)->seconds();

    $reported = $breaker->recordFailure();
    $this->travel(1)->seconds();

    expect($reported)->toBeFalse()
        ->and($breaker->allows())->toBeTrue();
});

it('closes after a success', function (): void {
    $breaker = openBreaker();
    $this->travel(config()->integer('sommelier.breaker.cooldown'))->seconds();
    $breaker->allows();

    $breaker->recordSuccess();

    expect($breaker->allows())->toBeTrue()
        ->and($breaker->allows())->toBeTrue();
});

it('forgets old failures after the window', function (): void {
    $breaker = resolve(CircuitBreaker::class);

    foreach (range(1, config()->integer('sommelier.breaker.failures') - 1) as $ignored) {
        $breaker->recordFailure();
    }

    $this->travel(config()->integer('sommelier.breaker.window') + 1)->seconds();
    $reported = $breaker->recordFailure();

    expect($reported)->toBeTrue()
        ->and($breaker->allows())->toBeTrue();
});
