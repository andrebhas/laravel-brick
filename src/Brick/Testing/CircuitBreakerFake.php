<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Testing;

use AndreBhas\Brick\Brick\Bridge\CircuitBreaker;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Test fake for the CircuitBreaker.
 *
 * Allows tests to simulate circuit states (open/closed/half-open)
 * and verify that circuit state handling works correctly.
 *
 * Usage:
 *   $fake = new CircuitBreakerFake();
 *   $fake->forceOpen('Hotel');
 *   app()->instance(CircuitBreaker::class, $fake);
 */
class CircuitBreakerFake extends CircuitBreaker
{
    /**
     * @var array<string, string>
     */
    protected array $forcedStates = [];

    /**
     * @var array<string, int>
     */
    protected array $recordedFailures = [];

    /**
     * @var array<string, int>
     */
    protected array $recordedSuccesses = [];

    public function __construct()
    {
        // No-op: avoid requiring real cache dependencies in tests
    }

    /**
     * Force a bridge's circuit to the "open" state.
     */
    public function forceOpen(string $bridge): static
    {
        $this->forcedStates[$bridge] = self::STATE_OPEN;

        return $this;
    }

    /**
     * Force a bridge's circuit to the "closed" state.
     */
    public function forceClose(string $bridge): static
    {
        $this->forcedStates[$bridge] = self::STATE_CLOSED;

        return $this;
    }

    /**
     * Force a bridge's circuit to the "half_open" state.
     */
    public function forceHalfOpen(string $bridge): static
    {
        $this->forcedStates[$bridge] = self::STATE_HALF_OPEN;

        return $this;
    }

    /**
     * Check availability based on forced state.
     */
    public function isAvailable(string $bridge): bool
    {
        $state = $this->getState($bridge);

        return $state !== self::STATE_OPEN;
    }

    /**
     * Record a success (increments counter for assertion).
     */
    public function recordSuccess(string $bridge): void
    {
        $this->recordedSuccesses[$bridge] = ($this->recordedSuccesses[$bridge] ?? 0) + 1;
    }

    /**
     * Record a failure (increments counter for assertion).
     */
    public function recordFailure(string $bridge): void
    {
        $this->recordedFailures[$bridge] = ($this->recordedFailures[$bridge] ?? 0) + 1;
    }

    /**
     * Get current fake state for a bridge.
     */
    public function getState(string $bridge): string
    {
        return $this->forcedStates[$bridge] ?? self::STATE_CLOSED;
    }

    /**
     * Get number of recorded failures for a bridge.
     */
    public function getFailures(string $bridge): int
    {
        return $this->recordedFailures[$bridge] ?? 0;
    }

    /**
     * Get number of recorded successes for a bridge.
     */
    public function getSuccesses(string $bridge): int
    {
        return $this->recordedSuccesses[$bridge] ?? 0;
    }

    /**
     * Reset all forced states and counters.
     */
    public function reset(string $bridge): void
    {
        unset(
            $this->forcedStates[$bridge],
            $this->recordedFailures[$bridge],
            $this->recordedSuccesses[$bridge],
        );
    }
}
