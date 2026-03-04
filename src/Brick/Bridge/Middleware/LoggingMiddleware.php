<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Log\LogManager;
use Throwable;

/**
 * Logs every bridge call with timing information.
 *
 * Records the bridge name, method, arguments summary,
 * duration, and result/error for each call.
 */
class LoggingMiddleware
{
    public function __construct(
        protected readonly LogManager $logger,
        protected readonly Config $config,
    ) {}

    /**
     * Handle an incoming bridge call.
     *
     * @param  Closure(string, string, array<int, mixed>): mixed  $next
     * @param  array<int, mixed>  $args
     * @return mixed
     * @throws Throwable
     */
    public function handle(Closure $next, string $bridge, string $method, array $args): mixed
    {
        $start = microtime(true);
        $channel = $this->config->get('logging.default', 'stack');

        $this->logger->channel($channel)->debug("Brick Bridge call: [{$bridge}::{$method}]", [
            'bridge' => $bridge,
            'method' => $method,
            'args_count' => count($args),
        ]);

        try {
            $result = $next($bridge, $method, $args);

            $duration = round((microtime(true) - $start) * 1000, 2);

            $this->logger->channel($channel)->debug("Brick Bridge success: [{$bridge}::{$method}] in {$duration}ms");

            return $result;
        } catch (Throwable $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);

            $this->logger->channel($channel)->error("Brick Bridge error: [{$bridge}::{$method}] in {$duration}ms", [
                'bridge'    => $bridge,
                'method'    => $method,
                'exception' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
