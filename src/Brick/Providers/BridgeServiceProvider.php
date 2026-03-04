<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Providers;

use AndreBhas\Brick\Brick\Bridge\CircuitBreaker;
use AndreBhas\Brick\Brick\Bridge\Contracts\Bridgeable;
use AndreBhas\Brick\Brick\Bridge\InternalGateway;
use AndreBhas\Brick\Brick\Support\Module;
use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the Bridge subsystem with the Laravel service container.
 *
 * This provider handles:
 *   - Binding CircuitBreaker with per-module or global configuration
 *   - Binding InternalGateway with the middleware pipeline
 *   - Auto-registering bridge classes from active modules
 */
class BridgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerCircuitBreaker();
        $this->registerInternalGateway();
    }

    public function boot(): void
    {
        if (! config('brick.bridge.enabled', true)) {
            return;
        }

        $this->bootBridges();
    }

    protected function registerCircuitBreaker(): void
    {
        $this->app->bind(CircuitBreaker::class, function ($app) {
            $config = config('brick.bridge.circuit_breaker.default', []);

            $cache = $app->make('cache')->store(
                config('brick.bridge.cache_store')
            );

            return new CircuitBreaker(
                cache: $cache,
                threshold: (int) ($config['threshold'] ?? 5),
                timeout: (int) ($config['timeout'] ?? 30),
                halfOpenMaxAttempts: (int) ($config['half_open_max_attempts'] ?? 3),
            );
        });
    }

    protected function registerInternalGateway(): void
    {
        $this->app->singleton(InternalGateway::class, function ($app) {
            $cache = $app->make('cache')->store(
                config('brick.bridge.cache_store')
            );

            return new InternalGateway(
                container: $app,
                cache: $cache,
                queue: $app->make('queue'),
                middlewares: config('brick.bridge.middlewares', []),
                queueName: config('brick.bridge.queue', 'default'),
                cacheTtl: (int) config('brick.bridge.cache_ttl', 3600),
            );
        });

        // Alias for convenience
        $this->app->alias(InternalGateway::class, 'brick.gateway');
    }

    /**
     * Walk active modules and register any bridge classes into the gateway.
     */
    protected function bootBridges(): void
    {
        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        /** @var InternalGateway $gateway */
        $gateway = $this->app->make(InternalGateway::class);

        foreach ($manager->getActiveModules() as $module) {
            if (! $module->hasBridge()) {
                continue;
            }

            $bridgeClass = $module->getBridgeClass();

            if (! $bridgeClass || ! class_exists($bridgeClass)) {
                continue;
            }

            if (! is_subclass_of($bridgeClass, Bridgeable::class)) {
                continue;
            }

            try {
                $gateway->register($bridgeClass);
            } catch (\Throwable) {
                // Non-fatal: log and continue booting other bridges
            }
        }
    }
}
