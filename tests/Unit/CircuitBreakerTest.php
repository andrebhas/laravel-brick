<?php

declare(strict_types=1);

/*
 * Tests for CircuitBreaker
 */

use AndreBhas\Brick\Brick\Bridge\CircuitBreaker;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;

beforeEach(function () {
    $this->cache = new Repository(new ArrayStore());
    $this->breaker = new CircuitBreaker($this->cache, threshold: 3, timeout: 30);
});

test('circuit starts in closed state', function () {
    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_CLOSED);
});

test('circuit remains closed below failure threshold', function () {
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');

    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_CLOSED)
        ->and($this->breaker->isAvailable('Hotel'))->toBeTrue();
});

test('circuit opens after reaching failure threshold', function () {
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');

    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_OPEN)
        ->and($this->breaker->isAvailable('Hotel'))->toBeFalse();
});

test('circuit can be manually reset', function () {
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');

    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_OPEN);

    $this->breaker->reset('Hotel');

    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_CLOSED)
        ->and($this->breaker->isAvailable('Hotel'))->toBeTrue();
});

test('recording success decrements failure count', function () {
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordSuccess('Hotel');

    expect($this->breaker->getFailures('Hotel'))->toBe(0);
});

test('different bridges have independent state', function () {
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');
    $this->breaker->recordFailure('Hotel');

    expect($this->breaker->getState('Hotel'))->toBe(CircuitBreaker::STATE_OPEN)
        ->and($this->breaker->getState('Payment'))->toBe(CircuitBreaker::STATE_CLOSED)
        ->and($this->breaker->isAvailable('Payment'))->toBeTrue();
});
