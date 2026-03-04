<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use RuntimeException;

/**
 * Implements the Circuit Breaker pattern for bridge calls.
 *
 * Tracks failures per bridge and transitions between three states:
 *   - closed:    Calls go through normally.
 *   - open:      Calls are rejected immediately (circuit tripped).
 *   - half_open: A limited number of trial calls are allowed to test recovery.
 *
 * State is persisted in the configured cache store so it survives across requests.
 * This class is Octane-safe as it holds no per-request static state.
 */
class CircuitBreaker
{
    public const STATE_CLOSED    = 'closed';
    public const STATE_OPEN      = 'open';
    public const STATE_HALF_OPEN = 'half_open';

    private const KEY_STATE         = 'brick_cb_%s_state';
    private const KEY_FAILURES      = 'brick_cb_%s_failures';
    private const KEY_OPEN_SINCE    = 'brick_cb_%s_open_since';
    private const KEY_HALF_ATTEMPTS = 'brick_cb_%s_half_attempts';

    public function __construct(
        protected readonly CacheRepository $cache,
        protected readonly int $threshold = 5,
        protected readonly int $timeout = 30,
        protected readonly int $halfOpenMaxAttempts = 3,
    ) {}

    /**
     * Determine if the circuit allows a call to proceed.
     *
     * @throws RuntimeException when circuit is open
     */
    public function isAvailable(string $bridge): bool
    {
        $state = $this->getState($bridge);

        if ($state === self::STATE_CLOSED) {
            return true;
        }

        if ($state === self::STATE_OPEN) {
            // Check if timeout has elapsed to transition to half-open
            $openSince = $this->cache->get($this->key(self::KEY_OPEN_SINCE, $bridge), 0);

            if ((time() - $openSince) >= $this->timeout) {
                $this->transitionTo($bridge, self::STATE_HALF_OPEN);
                $this->cache->put($this->key(self::KEY_HALF_ATTEMPTS, $bridge), 0, $this->timeout * 10);
                return true;
            }

            return false;
        }

        if ($state === self::STATE_HALF_OPEN) {
            $attempts = (int) $this->cache->get($this->key(self::KEY_HALF_ATTEMPTS, $bridge), 0);

            if ($attempts < $this->halfOpenMaxAttempts) {
                $this->cache->increment($this->key(self::KEY_HALF_ATTEMPTS, $bridge));
                return true;
            }

            return false;
        }

        return true;
    }

    /**
     * Record a successful call. If in half-open state, transition to closed.
     */
    public function recordSuccess(string $bridge): void
    {
        $state = $this->getState($bridge);

        if ($state === self::STATE_HALF_OPEN) {
            $this->reset($bridge);
        } elseif ($state === self::STATE_CLOSED) {
            // Optionally reduce failure count on success
            $failures = (int) $this->cache->get($this->key(self::KEY_FAILURES, $bridge), 0);
            if ($failures > 0) {
                $this->cache->decrement($this->key(self::KEY_FAILURES, $bridge));
            }
        }
    }

    /**
     * Record a failed call. If failures exceed threshold, open the circuit.
     */
    public function recordFailure(string $bridge): void
    {
        $failures = (int) $this->cache->get($this->key(self::KEY_FAILURES, $bridge), 0);
        $failures++;

        $this->cache->put($this->key(self::KEY_FAILURES, $bridge), $failures, $this->timeout * 100);

        if ($failures >= $this->threshold) {
            $this->transitionTo($bridge, self::STATE_OPEN);
            $this->cache->put($this->key(self::KEY_OPEN_SINCE, $bridge), time(), $this->timeout * 100);
        }
    }

    /**
     * Get the current state of the circuit for a given bridge.
     */
    public function getState(string $bridge): string
    {
        return $this->cache->get($this->key(self::KEY_STATE, $bridge), self::STATE_CLOSED);
    }

    /**
     * Get the current failure count for a bridge.
     */
    public function getFailures(string $bridge): int
    {
        return (int) $this->cache->get($this->key(self::KEY_FAILURES, $bridge), 0);
    }

    /**
     * Manually reset a circuit breaker to closed state.
     */
    public function reset(string $bridge): void
    {
        $this->cache->forget($this->key(self::KEY_FAILURES, $bridge));
        $this->cache->forget($this->key(self::KEY_OPEN_SINCE, $bridge));
        $this->cache->forget($this->key(self::KEY_HALF_ATTEMPTS, $bridge));
        $this->transitionTo($bridge, self::STATE_CLOSED);
    }

    /**
     * Transition the circuit to a new state.
     */
    protected function transitionTo(string $bridge, string $state): void
    {
        $this->cache->put($this->key(self::KEY_STATE, $bridge), $state, $this->timeout * 100);
    }

    /**
     * Build a cache key for the given template and bridge name.
     */
    protected function key(string $template, string $bridge): string
    {
        return sprintf($template, $bridge);
    }
}
