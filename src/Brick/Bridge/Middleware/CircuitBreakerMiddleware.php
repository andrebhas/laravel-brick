<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge\Middleware;

use AndreBhas\Brick\Brick\Bridge\CircuitBreaker;
use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use RuntimeException;
use Throwable;

/**
 * Circuit Breaker middleware for bridge calls.
 *
 * Prevents cascading failures by tracking error rates per bridge
 * and short-circuiting calls when the error threshold is exceeded.
 */
class CircuitBreakerMiddleware
{
    public function __construct(
        protected readonly Config $config,
        protected readonly CircuitBreaker $circuitBreaker,
    ) {}

    /**
     * Handle an incoming bridge call.
     *
     * @param  Closure(string, string, array<int, mixed>): mixed  $next
     * @param  array<int, mixed>  $args
     * @return mixed
     * @throws RuntimeException when the circuit is open
     * @throws Throwable
     */
    public function handle(Closure $next, string $bridge, string $method, array $args): mixed
    {
        if (! $this->circuitBreaker->isAvailable($bridge)) {
            throw new RuntimeException(
                "Circuit is open for bridge [{$bridge}]. "
                . "The module is temporarily unavailable. Please try again later.",
            );
        }

        try {
            $result = $next($bridge, $method, $args);
            $this->circuitBreaker->recordSuccess($bridge);
            return $result;
        } catch (Throwable $e) {
            $this->circuitBreaker->recordFailure($bridge);
            throw $e;
        }
    }
}
