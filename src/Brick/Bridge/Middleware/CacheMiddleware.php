<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge\Middleware;

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Caching middleware for bridge calls.
 *
 * Caches the result of bridge calls for a configurable TTL.
 * Uses a cache key derived from the bridge, method, and arguments.
 *
 * NOTE: This middleware is opt-in and not enabled by default as caching
 * is not appropriate for all bridge methods (e.g., write operations).
 * Enable it via config/brick.php and annotate bridge methods with
 * the desired TTL via a @cacheable doc block or method map.
 */
class CacheMiddleware
{
    public function __construct(
        protected readonly CacheRepository $cache,
        protected readonly int $ttl = 300,
    ) {}

    /**
     * Handle an incoming bridge call.
     *
     * @param  Closure(string, string, array<int, mixed>): mixed  $next
     * @param  array<int, mixed>  $args
     * @return mixed
     */
    public function handle(Closure $next, string $bridge, string $method, array $args): mixed
    {
        $cacheKey = $this->buildCacheKey($bridge, $method, $args);

        if ($this->cache->has($cacheKey)) {
            return $this->cache->get($cacheKey);
        }

        $result = $next($bridge, $method, $args);

        if ($result !== null) {
            $this->cache->put($cacheKey, $result, $this->ttl);
        }

        return $result;
    }

    /**
     * Build a deterministic cache key for the given call.
     *
     * @param  array<int, mixed>  $args
     */
    protected function buildCacheKey(string $bridge, string $method, array $args): string
    {
        return 'brick_cache_' . md5($bridge . '::' . $method . '::' . serialize($args));
    }
}
