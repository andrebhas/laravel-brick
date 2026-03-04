<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge;

use AndreBhas\Brick\Brick\Bridge\Contracts\Bridgeable;
use AndreBhas\Brick\Brick\Bridge\Jobs\BridgeJob;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Queue\QueueManager;
use RuntimeException;

/**
 * The primary entry point for inter-module communication.
 *
 * Provides synchronous calls (with middleware pipeline),
 * asynchronous calls (dispatched to queue), and internal
 * calls (bypassing middleware, used by BridgeJob).
 *
 * This class is Octane-safe as it holds no per-request static state.
 */
class InternalGateway
{
    /**
     * Registry of resolved bridge class instances, keyed by bridge name.
     *
     * @var array<string, Bridgeable>
     */
    protected array $resolved = [];

    /**
     * @param  array<int, string>  $middlewares
     */
    public function __construct(
        protected readonly Container $container,
        protected readonly CacheRepository $cache,
        protected readonly QueueManager $queue,
        protected readonly array $middlewares = [],
        protected readonly string $queueName = 'default',
        protected readonly int $cacheTtl = 3600,
    ) {}

    /**
     * Perform a synchronous bridge call, passing through the middleware pipeline.
     *
     * @param  mixed  ...$args
     * @throws RuntimeException if the bridge or method is not found/exposed
     */
    public function call(string $bridge, string $method, mixed ...$args): mixed
    {
        $this->assertMethodIsExposed($bridge, $method);

        return $this->runThroughPipeline($bridge, $method, $args);
    }

    /**
     * Dispatch an asynchronous bridge call to the queue.
     * Returns a unique Job ID that can be used to poll for the result.
     *
     * @param  mixed  ...$args
     */
    public function callAsync(string $bridge, string $method, mixed ...$args): string
    {
        $this->assertMethodIsExposed($bridge, $method);

        $jobId = $this->generateJobId($bridge, $method);

        $job = new BridgeJob(
            jobId: $jobId,
            bridge: $bridge,
            method: $method,
            args: $args,
            ttl: $this->cacheTtl,
        );

        $this->queue->connection()->pushOn($this->queueName, $job);

        // Store pending status immediately
        $this->cache->put('brick_async_' . $jobId, [
            'status' => 'pending',
            'queued_at' => now()->toIso8601String(),
        ], $this->cacheTtl);

        return $jobId;
    }

    /**
     * Retrieve the result of an async bridge call by its job ID.
     * Returns null if the result is not yet available.
     *
     * @return array{status: string, result?: mixed, error?: string, completed_at?: string}|null
     */
    public function getAsyncResult(string $jobId): ?array
    {
        /** @var array<string, mixed>|null $data */
        $data = $this->cache->get('brick_async_' . $jobId);

        return $data;
    }

    /**
     * Perform a bridge call WITHOUT going through the middleware pipeline.
     * This is used internally by BridgeJob to avoid double middleware application.
     *
     * @param  mixed  ...$args
     */
    public function callInternal(string $bridge, string $method, mixed ...$args): mixed
    {
        $this->assertMethodIsExposed($bridge, $method);

        $instance = $this->resolveBridge($bridge);

        return $instance->{$method}(...$args);
    }

    /**
     * Register a bridge class with the gateway.
     */
    public function register(string $bridgeClass): void
    {
        if (! is_subclass_of($bridgeClass, Bridgeable::class)) {
            throw new RuntimeException(
                "Bridge class [{$bridgeClass}] must implement " . Bridgeable::class,
            );
        }

        /** @var Bridgeable $bridgeClass */
        $name = $bridgeClass::getBridgeName();
        $this->resolved[$name] = $this->container->make($bridgeClass);
    }

    /**
     * Get all registered bridge names.
     *
     * @return string[]
     */
    public function getRegisteredBridges(): array
    {
        return array_keys($this->resolved);
    }

    /**
     * Check whether a bridge is registered.
     */
    public function hasBridge(string $bridge): bool
    {
        return isset($this->resolved[$bridge]);
    }

    /**
     * Resolve a bridge instance by name.
     *
     * @throws RuntimeException if bridge is not registered
     */
    protected function resolveBridge(string $bridge): Bridgeable
    {
        if (! isset($this->resolved[$bridge])) {
            throw new RuntimeException(
                "Bridge [{$bridge}] is not registered. "
                . "Ensure the module is active and has a bridge configured.",
            );
        }

        return $this->resolved[$bridge];
    }

    /**
     * Assert that a method is in the bridge's exposed methods list.
     *
     * @throws RuntimeException
     */
    protected function assertMethodIsExposed(string $bridge, string $method): void
    {
        $instance = $this->resolveBridge($bridge);
        $exposed = $instance::getExposedMethods();

        if (! in_array($method, $exposed, true)) {
            throw new RuntimeException(
                "Method [{$method}] is not exposed by bridge [{$bridge}]. "
                . "Exposed methods: " . implode(', ', $exposed),
            );
        }
    }

    /**
     * Run the call through the configured middleware pipeline.
     *
     * @param  array<int, mixed>  $args
     * @return mixed
     */
    protected function runThroughPipeline(string $bridge, string $method, array $args): mixed
    {
        $core = function (string $bridge, string $method, array $args): mixed {
            $instance = $this->resolveBridge($bridge);
            return $instance->{$method}(...$args);
        };

        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            function (mixed $carry, string $middlewareClass) {
                return function (string $bridge, string $method, array $args) use ($carry, $middlewareClass): mixed {
                    $middleware = $this->container->make($middlewareClass);
                    return $middleware->handle($carry, $bridge, $method, $args);
                };
            },
            $core,
        );

        return $pipeline($bridge, $method, $args);
    }

    /**
     * Generate a unique, deterministic job ID.
     */
    protected function generateJobId(string $bridge, string $method): string
    {
        return sprintf('%s_%s_%s_%s', $bridge, $method, now()->timestamp, bin2hex(random_bytes(6)));
    }
}
